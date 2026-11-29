<script setup>
import { ref, computed, shallowRef, onMounted, onBeforeUnmount } from 'vue'
import { api } from '@/services/api'
import { descargarArchivosBase64, descargarBase64 } from '@/utils/descargarArchivo'
import { useFormularioValidado } from '@/composables/useFormularioValidado'
import BaseButton from '@/components/BaseButton.vue'
import BaseField from '@/components/BaseField.vue'
import BaseInput from '@/components/BaseInput.vue'
import BaseAlert from '@/components/BaseAlert.vue'
import BaseSpinner from '@/components/BaseSpinner.vue'
import BaseBadge from '@/components/BaseBadge.vue'
import BannerLlaveEfimera from '@/components/BannerLlaveEfimera.vue'
import ModalAdvertencia from '@/components/ModalAdvertencia.vue'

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

const estado = ref(null)
const cargandoEstado = ref(false)
const errorEstado = ref(null)
const procesando = ref(false)
const alerta = ref(null)
const mostrarModal = ref(false)
// Solo en memoria mientras la vista está montada; nunca en localStorage/sessionStorage/IndexedDB
const archivosPendientes = shallowRef([])

const existeCertificado = computed(() => estado.value?.existe === true)
const bloqueado = computed(() => procesando.value || cargandoEstado.value || !!errorEstado.value)

function normalizarError(err, mensajePorDefecto) {
  if (err?.codigo) {
    return { codigo: err.codigo, mensaje: MENSAJES_CODIGO[err.codigo] ?? err.message ?? mensajePorDefecto }
  }
  // fetch lanza TypeError solo cuando no hay conexión con el servidor
  if (err instanceof TypeError) return { codigo: 'ERROR_RED', mensaje: MENSAJES_CODIGO.ERROR_RED }
  return { codigo: 'ERROR_INESPERADO', mensaje: mensajePorDefecto }
}

function formatearFecha(iso) {
  if (!iso) return '—'
  const fecha = new Date(iso)
  return Number.isNaN(fecha.getTime()) ? iso : fecha.toLocaleString('es-MX', { dateStyle: 'long', timeStyle: 'short' })
}

async function cargarEstado() {
  cargandoEstado.value = true
  errorEstado.value = null
  try {
    const data = await api.adminEstado()
    estado.value = {
      existe: Boolean(data.existe),
      administrador: data.administrador ?? null,
      huella: data.huella ?? null,
      fecha: data.fecha ?? null
    }
  } catch (err) {
    errorEstado.value = normalizarError(err, 'No fue posible consultar el estado del certificado de administrador.')
  } finally {
    cargandoEstado.value = false
  }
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
  alEnviar(() => {
    if (existeCertificado.value) mostrarModal.value = true
    else ejecutarGeneracion(false)
  })
}

function confirmarRegeneracion() {
  mostrarModal.value = false
  ejecutarGeneracion(true)
}

async function ejecutarGeneracion(regenerar) {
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
      mensaje: `${regenerar ? 'No se pudo regenerar el certificado.' : 'No se pudo generar el certificado.'} ${mensaje}`,
      codigo
    }
    procesando.value = false
    if (codigo === 'SIN_CERT_ADMIN') cargarEstado()
    return
  }

  cargarEstado()

  try {
    await descargarArchivosBase64(archivosPendientes.value)
    alerta.value = {
      tipo: 'exito',
      mensaje: `${data.mensaje ?? 'Certificado de administrador generado.'} Se descargaron los 3 archivos.`,
      pasos: regenerar
        ? [
            'Guarda la nueva llave privada en un lugar seguro y elimina la anterior.',
            'Los certificados de usuario emitidos antes ya no son válidos: deberán solicitarse de nuevo.',
            'Usa la nueva llave privada para firmar las solicitudes de certificado pendientes.'
          ]
        : [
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
    descargarBase64(archivo.nombre, archivo.contenidoBase64, archivo.mime)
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

onMounted(cargarEstado)
onBeforeUnmount(limpiarArchivos)
</script>

<template>
  <section class="view panel-admin">
    <header class="panel-admin__encabezado">
      <h1>Panel de administrador</h1>
      <p class="texto-suave">Gestión del certificado autofirmado del administrador (raíz de la cadena de confianza).</p>
    </header>

    <div v-if="alerta" class="panel-admin__alerta">
      <BaseAlert :tipo="alerta.tipo" :mensaje="alerta.mensaje" cerrable @cerrar="alerta = null" />
      <ol v-if="alerta.pasos?.length" class="panel-admin__pasos">
        <li v-for="paso in alerta.pasos" :key="paso">{{ paso }}</li>
      </ol>
      <p v-if="alerta.codigo" class="panel-admin__codigo">Código: {{ alerta.codigo }}</p>
    </div>

    <!-- Estado del certificado -->
    <article class="tarjeta tarjeta--clave">
      <div class="tarjeta__cabecera">
        <h2>Estado del certificado</h2>
        <BaseButton variante="texto" texto="Actualizar" :disabled="cargandoEstado || procesando" @click="cargarEstado" />
      </div>

      <div class="tarjeta__cuerpo">
        <BaseSpinner v-if="cargandoEstado" activo etiqueta="Consultando estado…" />

        <template v-else-if="errorEstado">
          <BaseAlert tipo="error" :mensaje="errorEstado.mensaje" />
          <p class="panel-admin__codigo">Código: {{ errorEstado.codigo }}</p>
          <BaseButton variante="secundario" texto="Reintentar" @click="cargarEstado" />
        </template>

        <template v-else-if="estado">
          <BaseBadge
            :tipo="existeCertificado ? 'exito' : 'aviso'"
            :texto="existeCertificado ? 'Certificado de administrador vigente' : 'Aún no existe certificado de administrador'"
          />

          <dl v-if="existeCertificado" class="detalles">
            <dt>Nombre (CN)</dt><dd>{{ estado.administrador?.nombre ?? '—' }}</dd>
            <dt>Área (OU)</dt><dd>{{ estado.administrador?.organizacion ?? '—' }}</dd>
            <dt>Correo</dt><dd>{{ estado.administrador?.correo ?? '—' }}</dd>
            <dt>Emisor</dt><dd><BaseBadge tipo="laton" texto="Autofirmado" /></dd>
            <dt>Huella SHA-512</dt><dd><code class="dato">{{ estado.huella ?? '—' }}</code></dd>
            <dt>Generado</dt><dd>{{ formatearFecha(estado.fecha) }}</dd>
          </dl>
          <p v-else class="texto-suave">
            Genera el certificado de administrador para poder firmar las solicitudes de certificado de los usuarios.
          </p>
        </template>
      </div>
    </article>

    <!-- Formulario -->
    <article class="tarjeta">
      <div class="tarjeta__cabecera">
        <h2>{{ existeCertificado ? 'Regenerar certificado' : 'Generar certificado' }}</h2>
      </div>

      <form class="tarjeta__cuerpo formulario" novalidate @submit.prevent="alEnviarFormulario">
        <fieldset :disabled="bloqueado">
          <BaseField class="campo--completo" label="Nombre del administrador" requerido :error="errorVisible.nombre">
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

        <div class="formulario__acciones">
          <BaseButton variante="secundario" texto="Limpiar" :disabled="procesando" @click="restablecerFormulario" />
          <BaseButton
            type="submit"
            :variante="existeCertificado ? 'peligro' : 'primario'"
            :texto="existeCertificado ? 'Regenerar certificado' : 'Generar certificado'"
            :cargando="procesando"
            :disabled="bloqueado"
          />
        </div>
      </form>
    </article>

    <!-- Descargas pendientes (solo memoria) -->
    <article v-if="archivosPendientes.length" class="tarjeta">
      <div class="tarjeta__cabecera">
        <h2>Archivos generados</h2>
      </div>
      <div class="tarjeta__cuerpo">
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
      </div>
    </article>

    <ModalAdvertencia
      :abierto="mostrarModal"
      titulo="Regenerar certificado de administrador"
      texto-confirmar="Sí, regenerar"
      texto-cancelar="Cancelar"
      @cancelar="mostrarModal = false"
      @confirmar="confirmarRegeneracion"
    >
      <p>Ya existe un certificado de administrador. Al regenerarlo:</p>
      <ul>
        <li>Se crean <strong>nuevas llaves</strong> y la llave privada actual deja de servir.</li>
        <li>El certificado actual queda <strong>no vigente</strong>: todos los certificados de usuario emitidos con él dejan de pasar la verificación de cadena.</li>
        <li>Las solicitudes de empleo ya firmadas mostrarán que su certificado no fue emitido por el administrador vigente.</li>
      </ul>
      <p><strong>Después deberás:</strong> resguardar la nueva llave privada y firmar de nuevo los certificados de los usuarios.</p>
    </ModalAdvertencia>
  </section>
</template>

<style scoped>
.panel-admin {
  max-width: 720px;
  margin: var(--esp-6) auto;
  padding: var(--esp-6);
  display: flex;
  flex-direction: column;
  gap: var(--esp-5);
}
.panel-admin__encabezado h1 { margin: 0 0 var(--esp-1); font-size: 24px; font-weight: 600; color: var(--color-tinta); }
.panel-admin__encabezado p { margin: 0; }
.texto-suave { color: var(--color-tinta-suave); }

.panel-admin__pasos { margin: var(--esp-2) 0 0; padding-left: var(--esp-5); color: var(--color-tinta); font-size: 14px; }
.panel-admin__codigo { margin: var(--esp-1) 0 0; font-family: var(--fuente-datos); font-size: 13px; color: var(--color-tinta-suave); }

.tarjeta {
  background: var(--color-carta);
  border: 1px solid var(--color-borde);
  border-radius: var(--radio);
  box-shadow: var(--sombra-1);
  overflow: hidden;
}
.tarjeta--clave { border-top: 3px solid var(--color-laton); }
.tarjeta__cabecera {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: var(--esp-3);
  padding: var(--esp-3) var(--esp-5);
  background: var(--color-papel);
  border-bottom: 1px solid var(--color-borde);
}
.tarjeta__cabecera h2 { margin: 0; font-size: 16px; font-weight: 600; color: var(--color-tinta); }
.tarjeta__cuerpo { padding: var(--esp-5); display: flex; flex-direction: column; gap: var(--esp-4); }

.detalles { display: grid; grid-template-columns: max-content 1fr; gap: var(--esp-2) var(--esp-4); margin: 0; }
.detalles dt { font-size: 13px; font-weight: 600; color: var(--color-tinta-suave); }
.detalles dd { margin: 0; color: var(--color-tinta); word-break: break-all; }

.dato {
  font-family: var(--fuente-datos);
  font-size: 13px;
  background: var(--color-papel);
  border-radius: var(--radio-sm);
  padding: 2px var(--esp-2);
  word-break: break-all;
}

.formulario fieldset {
  border: none;
  padding: 0;
  margin: 0;
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: var(--esp-4);
}
.campo--completo { grid-column: 1 / -1; }

.parametros {
  border: 1px solid var(--color-borde);
  border-radius: var(--radio-sm);
  padding: var(--esp-3) var(--esp-4);
  background: var(--color-papel);
}
.parametros summary { cursor: pointer; font-size: 14px; font-weight: 600; color: var(--color-tinta-suave); }
.parametros .detalles { margin-top: var(--esp-3); }

.formulario__acciones {
  display: flex;
  justify-content: flex-end;
  gap: var(--esp-3);
  padding-top: var(--esp-4);
  border-top: 1px solid var(--color-borde);
}

.descargas { list-style: none; padding: 0; margin: 0; display: grid; gap: var(--esp-2); }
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
  .panel-admin { margin: var(--esp-4); padding: var(--esp-4); }
  .formulario fieldset { grid-template-columns: 1fr; }
  .detalles { grid-template-columns: 1fr; }
}
</style>