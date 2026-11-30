<script setup>
import { ref, shallowRef, onBeforeUnmount } from 'vue'
import { api } from '@/services/api'
import { descargarArchivosBase64, descargarBase64 } from '@/utils/descargas'
import { useFormularioValidado } from '@/composables/useFormularioValidado'
import BaseButton from '@/components/BaseButton.vue'
import BaseField from '@/components/BaseField.vue'
import BaseInput from '@/components/BaseInput.vue'
import BaseAlert from '@/components/BaseAlert.vue'
import BannerLlaveEfimera from '@/components/BannerLlaveEfimera.vue'

// Parámetros fijos del criptosistema (README): se muestran solo como información
const PARAMETROS_FIJOS = [
  { etiqueta: 'País (C)', valor: 'MX' },
  { etiqueta: 'Estado (ST)', valor: 'Chiapas' },
  { etiqueta: 'Localidad (L)', valor: 'Tuxtla Gutiérrez' },
  { etiqueta: 'Organización (O)', valor: 'Instituto Tecnológico de Tuxtla Gutiérrez' },
  { etiqueta: 'Llave', valor: 'RSA 2048 bits' },
  { etiqueta: 'Resumen', valor: 'SHA-512' },
  { etiqueta: 'Vigencia', valor: '1825 días (5 años)' }
]

// Nombre y tipo de cada archivo que devuelve POST /api/admin/certificado
const ARCHIVOS_ADMIN = [
  { clave: 'llave_privada', nombre: 'admin_llave_privada.key', mime: 'application/x-pem-file' },
  { clave: 'llave_publica', nombre: 'admin_llave_publica.pem', mime: 'application/x-pem-file' },
  { clave: 'certificado', nombre: 'admin_certificado.crt', mime: 'application/x-x509-ca-cert' }
]

// Traducción de códigos de la API; si no hay traducción se usa el mensaje del servidor
const MENSAJES_CODIGO = {
  SIN_CERT_ADMIN: 'Aún no existe un certificado de administrador.',
  ERROR_RED: 'No se pudo conectar con el servidor. Verifica que la API esté en ejecución.',
  RESPUESTA_INCOMPLETA: 'El servidor no devolvió los 3 archivos esperados.'
}

const valoresIniciales = () => ({ nombre: '', organizacion: '', correo: '' })

const reglas = {
  nombre: [
    { validar: (v) => !!String(v).trim(), mensaje: 'Escribe el nombre del administrador.' },
    { validar: (v) => String(v).trim().length <= 64, mensaje: 'Máximo 64 caracteres.' }
  ],
  organizacion: [
    { validar: (v) => !!String(v).trim(), mensaje: 'Escribe el área u organización del administrador.' },
    { validar: (v) => String(v).trim().length <= 64, mensaje: 'Máximo 64 caracteres.' }
  ],
  correo: [
    { validar: (v) => !!String(v).trim(), mensaje: 'Escribe el correo electrónico del administrador.' },
    { validar: (v) => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(String(v).trim()), mensaje: 'El correo no tiene un formato válido.' }
  ]
}

const { datos: form, errorVisible, marcarTocado, alEnviar } = useFormularioValidado(valoresIniciales(), reglas)

const procesando = ref(false)
const alerta = ref(null)
// Solo en memoria mientras la vista está montada; nunca en localStorage/sessionStorage/IndexedDB
const archivosPendientes = shallowRef([])

function normalizarError(err, mensajePorDefecto) {
  if (err?.codigo) {
    return { codigo: err.codigo, mensaje: MENSAJES_CODIGO[err.codigo] ?? err.message ?? mensajePorDefecto }
  }
  // fetch lanza TypeError solo cuando no hay conexión con el servidor
  if (err instanceof TypeError) return { codigo: 'ERROR_RED', mensaje: MENSAJES_CODIGO.ERROR_RED }
  return { codigo: 'ERROR_INESPERADO', mensaje: mensajePorDefecto }
}

function construirPayload() {
  return {
    nombre: form.nombre.trim(),
    organizacion: form.organizacion.trim(),
    correo: form.correo.trim()
  }
}

function alEnviarFormulario() {
  alerta.value = null
  alEnviar(() => ejecutarGeneracion())
}

async function ejecutarGeneracion() {
  procesando.value = true
  alerta.value = null
  limpiarArchivos()

  let data
  try {
    data = await api.generarCertificadoAdmin(construirPayload())
    const archivos = ARCHIVOS_ADMIN.map((a) => ({ ...a, contenidoBase64: data?.archivos?.[a.clave] }))
    if (archivos.some((a) => !a.contenidoBase64)) {
      throw Object.assign(new Error(MENSAJES_CODIGO.RESPUESTA_INCOMPLETA), { codigo: 'RESPUESTA_INCOMPLETA' })
    }
    archivosPendientes.value = archivos
  } catch (err) {
    const { codigo, mensaje } = normalizarError(err, 'Ocurrió un error inesperado al generar el certificado.')
    alerta.value = {
      tipo: 'error',
      mensaje: `No se pudo generar el certificado. ${mensaje}`,
      codigo
    }
    procesando.value = false
    return
  }

  try {
    await descargarArchivosBase64(archivosPendientes.value)
    alerta.value = {
      tipo: 'exito',
      mensaje: `${data.mensaje ?? 'Certificado de administrador generado.'} Se descargaron los 3 archivos.`,
      pasos: [
        'Guarda la llave privada en un lugar seguro; no se podrá volver a descargar.',
        'La necesitarás para firmar las solicitudes de certificado de los usuarios.'
      ]
    }
  } catch {
    alerta.value = {
      tipo: 'aviso',
      mensaje: 'El certificado se creó, pero la descarga falló. Usa los botones de descarga de abajo antes de salir de esta página.',
      codigo: 'ERROR_DESCARGA'
    }
  } finally {
    procesando.value = false
  }
}

function descargarUno(archivo) {
  try {
    descargarBase64(archivo.contenidoBase64, archivo.nombre, archivo.mime)
  } catch {
    alerta.value = { tipo: 'error', mensaje: `No se pudo descargar ${archivo.nombre}.`, codigo: 'ERROR_DESCARGA' }
  }
}

function limpiarArchivos() {
  archivosPendientes.value = []
}

function restablecerFormulario() {
  Object.assign(form, valoresIniciales())
}

onBeforeUnmount(limpiarArchivos)
</script>

<template>
  <section class="view">
    <h1>Panel de administrador</h1>
    <p class="texto-suave">
      Gestiona el certificado autofirmado del administrador, raíz de la cadena de confianza.
    </p>

    <BannerLlaveEfimera />

    <div v-if="alerta" class="admin-alerta">
      <BaseAlert :tipo="alerta.tipo" :mensaje="alerta.mensaje" cerrable @cerrar="alerta = null" />
      <ol v-if="alerta.pasos?.length" class="admin-pasos">
        <li v-for="paso in alerta.pasos" :key="paso">{{ paso }}</li>
      </ol>
      <p v-if="alerta.codigo" class="admin-codigo">Código: {{ alerta.codigo }}</p>
    </div>

    <h2>Generar certificado</h2>

    <form class="form-certificado" novalidate @submit.prevent="alEnviarFormulario">
      <fieldset :disabled="procesando">
        <BaseField label="Nombre del administrador" requerido :error="errorVisible.nombre">
          <template #default="{ id, errorId, invalido }">
            <BaseInput :id="id" v-model="form.nombre" name="nombre" maxlength="64" placeholder="Juan Pérez"
              :invalido="invalido" :aria-describedby="errorId" @blur="marcarTocado('nombre')" />
          </template>
        </BaseField>

        <BaseField label="Área u organización" requerido ayuda="Va en el certificado como unidad (OU)." :error="errorVisible.organizacion">
          <template #default="{ id, errorId, helpId, invalido }">
            <BaseInput :id="id" v-model="form.organizacion" name="organizacion" maxlength="64" placeholder="Ing. en Sistemas"
              :invalido="invalido" :aria-describedby="`${helpId} ${errorId}`" @blur="marcarTocado('organizacion')" />
          </template>
        </BaseField>

        <BaseField label="Correo electrónico" requerido :error="errorVisible.correo">
          <template #default="{ id, errorId, invalido }">
            <BaseInput :id="id" v-model="form.correo" name="correo" type="email" maxlength="255" placeholder="admin@tuxtla.tecnm.mx"
              :invalido="invalido" :aria-describedby="errorId" @blur="marcarTocado('correo')" />
          </template>
        </BaseField>
      </fieldset>

      <details class="parametros">
        <summary>Parámetros fijos del certificado</summary>
        <dl class="detalles">
          <template v-for="p in PARAMETROS_FIJOS" :key="p.etiqueta">
            <dt>{{ p.etiqueta }}</dt><dd>{{ p.valor }}</dd>
          </template>
        </dl>
      </details>

      <div class="form-acciones">
        <BaseButton variante="secundario" texto="Limpiar" :disabled="procesando" @click="restablecerFormulario" />
        <BaseButton
          type="submit"
          texto="Generar certificado"
          :cargando="procesando"
          :disabled="procesando"
        />
      </div>
    </form>

    <template v-if="archivosPendientes.length">
      <h2>Archivos generados</h2>
      <BannerLlaveEfimera>
        La llave privada solo existe en esta pestaña: guárdala ahora. El servidor no la conserva y se descarta al salir.
      </BannerLlaveEfimera>
      <ul class="descargas">
        <li v-for="archivo in archivosPendientes" :key="archivo.nombre">
          <code class="dato">{{ archivo.nombre }}</code>
          <BaseButton variante="secundario" texto="Descargar" @click="descargarUno(archivo)" />
        </li>
      </ul>
      <BaseButton variante="texto" texto="Ya los guardé, descartar de memoria" @click="limpiarArchivos" />
    </template>
  </section>
</template>

<style scoped>
.form-certificado fieldset {
  border: 0;
  padding: 0;
  margin: 0;
}

.admin-alerta {
  display: flex;
  flex-direction: column;
  gap: var(--esp-2);
}

.admin-pasos {
  margin: 0;
  padding-left: var(--esp-5);
  color: var(--color-tinta);
  font-size: 14px;
}

.admin-codigo {
  margin: 0;
  font-family: var(--fuente-datos);
  font-size: 13px;
  color: var(--color-tinta-suave);
}

.detalles {
  display: grid;
  grid-template-columns: max-content 1fr;
  gap: var(--esp-2) var(--esp-4);
  margin: var(--esp-2) 0 0;
}

.detalles dt {
  font-size: 13px;
  font-weight: 600;
  color: var(--color-tinta-suave);
}

.detalles dd {
  margin: 0;
  color: var(--color-tinta);
  word-break: break-all;
}

.dato {
  font-family: var(--fuente-datos);
  font-size: 13px;
  background: var(--color-papel);
  border-radius: var(--radio-sm);
  padding: 2px var(--esp-2);
  word-break: break-all;
}

.parametros {
  margin: var(--esp-4) 0 0;
  border: 1px solid var(--color-borde);
  border-radius: var(--radio-sm);
  padding: var(--esp-3) var(--esp-4);
  background: var(--color-papel);
}

.parametros summary {
  cursor: pointer;
  font-size: 14px;
  font-weight: 600;
  color: var(--color-tinta-suave);
}

.parametros .detalles {
  margin-top: var(--esp-3);
}

.form-acciones {
  display: flex;
  justify-content: flex-end;
  gap: var(--esp-3);
  margin-top: var(--esp-4);
  padding-top: var(--esp-4);
  border-top: 1px solid var(--color-borde);
}

.descargas {
  list-style: none;
  padding: 0;
  margin: var(--esp-3) 0;
  display: grid;
  gap: var(--esp-2);
}

.descargas li {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: var(--esp-3);
  padding: var(--esp-2) var(--esp-3);
  border: 1px solid var(--color-borde);
  border-radius: var(--radio-sm);
}

@media (max-width: 640px) {
  .detalles {
    grid-template-columns: 1fr;
  }
}
</style>