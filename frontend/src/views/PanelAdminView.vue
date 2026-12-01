<script setup>
import { ref, shallowRef, onMounted, onBeforeUnmount } from 'vue'
import { api } from '@/services/api'
import { descargarArchivosBase64, descargarBase64 } from '@/utils/descargas'
import { useFormularioValidado } from '@/composables/useFormularioValidado'
import BaseButton from '@/components/BaseButton.vue'
import BaseField from '@/components/BaseField.vue'
import BaseInput from '@/components/BaseInput.vue'
import BaseAlert from '@/components/BaseAlert.vue'
import PanelEntregables from '@/components/PanelEntregables.vue'
import ModalAdvertencia from '@/components/ModalAdvertencia.vue'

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
const modalAbierto = ref(false)
const adminExiste = ref(false)
// Solo en memoria mientras la vista está montada; nunca en localStorage/sessionStorage/IndexedDB
const archivosPendientes = shallowRef([])

onMounted(async () => {
  try {
    const estado = await api.adminEstado()
    adminExiste.value = Boolean(estado?.existe)
  } catch {
    adminExiste.value = false
  }
})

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
  alEnviar(() => {
    if (adminExiste.value) {
      modalAbierto.value = true
      return
    }
    ejecutarGeneracion()
  })
}

function confirmarRegeneracion() {
  modalAbierto.value = false
  ejecutarGeneracion()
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
  <section class="view" :class="{ 'view--panel': archivosPendientes.length > 0 }">
    <div class="view-contenido">
    <h1>Panel de administrador</h1>
    <p class="texto-suave">
      Gestiona el certificado autofirmado del administrador, raíz de la cadena de confianza.
    </p>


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

        <BaseField label="Área u organización" requerido :error="errorVisible.organizacion">
          <template #default="{ id, errorId, invalido }">
            <BaseInput :id="id" v-model="form.organizacion" name="organizacion" maxlength="64" placeholder="Ing. en Sistemas"
              :invalido="invalido" :aria-describedby="errorId" @blur="marcarTocado('organizacion')" />
          </template>
        </BaseField>

        <BaseField label="Correo electrónico" requerido :error="errorVisible.correo">
          <template #default="{ id, errorId, invalido }">
            <BaseInput :id="id" v-model="form.correo" name="correo" type="email" maxlength="255" placeholder="admin@tuxtla.tecnm.mx"
              :invalido="invalido" :aria-describedby="errorId" @blur="marcarTocado('correo')" />
          </template>
        </BaseField>
      </fieldset>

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
    </div>

    <PanelEntregables :visible="archivosPendientes.length > 0" titulo="Archivos generados">
      <div v-for="archivo in archivosPendientes" :key="archivo.nombre" class="panel-item">
        <code class="panel-dato">{{ archivo.nombre }}</code>
        <BaseButton variante="secundario" texto="Descargar" @click="descargarUno(archivo)" />
      </div>
      <p class="panel-nota">
        Guarda los 3 archivos ahora: no podrás volver a descargarlos. Sin la llave privada
        no podrás firmar las solicitudes de certificado.
      </p>
    </PanelEntregables>

    <ModalAdvertencia
      :abierto="modalAbierto"
      titulo="¿Regenerar el certificado de administrador?"
      texto-confirmar="Sí, regenerar"
      texto-cancelar="Cancelar"
      @confirmar="confirmarRegeneracion"
      @cancelar="modalAbierto = false"
    >
      Ya hay un certificado de administrador. Si creas uno nuevo,
      <strong>la llave anterior dejará de ser válida</strong> y
      <strong>todos los certificados de usuario emitidos con ella quedarán sin validez</strong>;
      tendrás que <strong>volver a emitirlos uno por uno</strong>.
      <strong>No se puede deshacer.</strong>
    </ModalAdvertencia>
  </section>
</template>

<style scoped>
.view {
  display: grid;
  gap: var(--esp-6);
  max-width: 1180px;
  margin-inline: auto;
  grid-template-columns: minmax(0, 1fr);
  align-items: start;
}

/* El panel solo reserva su columna cuando hay algo que mostrar; si no,
   dejaba una franja vacía a la derecha del formulario. */
.view--panel {
  grid-template-columns: minmax(0, 1fr) minmax(0, 360px);
}

/* Sin panel lateral el contenido se centra en su ancho de lectura; con el
   grid de una sola columna heredaba los 1180px y quedaba pegado a la izquierda. */
.view:not(.view--panel) {
  max-width: 720px;
}

@media (max-width: 980px) {
  .view {
    max-width: 640px;
    grid-template-columns: minmax(0, 1fr);
  }
}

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

.form-acciones {
  display: flex;
  justify-content: flex-end;
  gap: var(--esp-3);
  margin-top: var(--esp-4);
  padding-top: var(--esp-4);
  border-top: 1px solid var(--color-borde);
}

/* El énfasis del aviso de regeneración tiene que notarse: la acción es
   irreversible y deja sin validez los certificados ya emitidos. */
.modal-cuerpo strong {
  color: var(--color-tinta);
  font-weight: 700;
}
</style>