<script setup>
import { ref, reactive, computed, shallowRef, onMounted, onBeforeUnmount } from 'vue'
import { obtenerEstadoAdmin, generarCertificadoAdmin } from '@/services/adminService'
import { ApiError } from '@/api/httpClient'
import { descargarArchivosBase64, descargarBase64 } from '@/utils/descargarArchivo'
import SpinnerCarga from '@/components/SpinnerCarga.vue'
import AlertaMensaje from '@/components/AlertaMensaje.vue'
import ModalAdvertencia from '@/components/ModalRegenerarCertificado.vue'

const TAMANOS_LLAVE = [2048, 3072, 4096]
const CODIGOS_DESINCRONIZADOS = ['CERT_ADMIN_EXISTENTE', 'SIN_CERT_ADMIN']

const valoresIniciales = () => ({
  commonName: '',
  organizacion: '',
  unidadOrganizacional: '',
  localidad: '',
  estado: '',
  pais: 'MX',
  correo: '',
  diasValidez: 365,
  tamanoLlave: 2048
})

const estado = ref(null)
const cargandoEstado = ref(false)
const errorEstado = ref(null)
const procesando = ref(false)
const alerta = ref(null)
const mostrarModal = ref(false)
const form = reactive(valoresIniciales())
const errores = reactive({})
// Solo en memoria mientras la vista está montada; nunca en localStorage/sessionStorage/IndexedDB
const archivosPendientes = shallowRef([])

const existeCertificado = computed(() => estado.value?.existe === true)
const textoBoton = computed(() => (existeCertificado.value ? 'Regenerar certificado' : 'Generar certificado'))

let controladorEstado = null

function normalizarError(err, mensajePorDefecto) {
  if (err instanceof ApiError) return { codigo: err.codigo, mensaje: err.mensaje }
  return { codigo: 'ERROR_INESPERADO', mensaje: mensajePorDefecto }
}

function formatearFecha(iso) {
  if (!iso) return '—'
  const fecha = new Date(iso)
  return Number.isNaN(fecha.getTime()) ? iso : fecha.toLocaleString('es-MX', { dateStyle: 'long', timeStyle: 'short' })
}

async function cargarEstado() {
  controladorEstado?.abort()
  const ctrl = new AbortController()
  controladorEstado = ctrl
  cargandoEstado.value = true
  errorEstado.value = null
  try {
    const data = await obtenerEstadoAdmin({ signal: ctrl.signal })
    estado.value = { existe: Boolean(data.existe), certificado: data.certificado ?? null }
  } catch (err) {
    if (err?.name === 'AbortError') return
    errorEstado.value = normalizarError(err, 'No fue posible consultar el estado del certificado de administrador.')
  } finally {
    if (controladorEstado === ctrl) cargandoEstado.value = false
  }
}

function validar() {
  Object.keys(errores).forEach((k) => delete errores[k])

  const cn = form.commonName.trim()
  if (!cn) errores.commonName = 'El nombre común (CN) es obligatorio.'
  else if (cn.length > 64) errores.commonName = 'Máximo 64 caracteres.'

  if (!form.organizacion.trim()) errores.organizacion = 'La organización es obligatoria.'

  if (!/^[A-Za-z]{2}$/.test(form.pais.trim())) errores.pais = 'Usa el código ISO de 2 letras (p. ej. MX).'

  const correo = form.correo.trim()
  if (correo && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(correo)) errores.correo = 'Correo electrónico no válido.'

  const dias = Number(form.diasValidez)
  if (!Number.isInteger(dias) || dias < 1 || dias > 3650) errores.diasValidez = 'Debe ser un entero entre 1 y 3650.'

  if (!TAMANOS_LLAVE.includes(Number(form.tamanoLlave))) errores.tamanoLlave = 'Tamaño de llave no permitido.'

  return Object.keys(errores).length === 0
}

function construirPayload(regenerar) {
  return {
    regenerar,
    commonName: form.commonName.trim(),
    organizacion: form.organizacion.trim(),
    unidadOrganizacional: form.unidadOrganizacional.trim() || null,
    localidad: form.localidad.trim() || null,
    estado: form.estado.trim() || null,
    pais: form.pais.trim().toUpperCase(),
    correo: form.correo.trim() || null,
    diasValidez: Number(form.diasValidez),
    tamanoLlave: Number(form.tamanoLlave)
  }
}

function alEnviar() {
  alerta.value = null
  if (!validar()) {
    alerta.value = { tipo: 'error', titulo: 'Revisa el formulario', mensaje: 'Hay campos con datos inválidos.', codigo: '' }
    return
  }
  if (existeCertificado.value) mostrarModal.value = true
  else ejecutarGeneracion(false)
}

async function ejecutarGeneracion(regenerar) {
  procesando.value = true
  alerta.value = null
  limpiarArchivos()

  let data
  try {
    data = await generarCertificadoAdmin(construirPayload(regenerar))
    const archivos = Array.isArray(data.archivos) ? data.archivos : []
    if (archivos.length !== 3 || archivos.some((a) => !a?.nombre || !a?.contenidoBase64)) {
      throw new ApiError({ codigo: 'RESPUESTA_INCOMPLETA', mensaje: 'El servidor no devolvió los 3 archivos esperados.' })
    }
    archivosPendientes.value = archivos
    estado.value = { existe: true, certificado: data.certificado ?? null }
  } catch (err) {
    const { codigo, mensaje } = normalizarError(err, 'Ocurrió un error inesperado al generar el certificado.')
    alerta.value = {
      tipo: 'error',
      titulo: regenerar ? 'No se pudo regenerar el certificado' : 'No se pudo generar el certificado',
      mensaje,
      codigo
    }
    mostrarModal.value = false
    procesando.value = false
    if (CODIGOS_DESINCRONIZADOS.includes(codigo)) cargarEstado()
    return
  }

  mostrarModal.value = false

  try {
    await descargarArchivosBase64(archivosPendientes.value)
    alerta.value = {
      tipo: 'exito',
      titulo: regenerar ? 'Certificado regenerado' : 'Certificado generado',
      mensaje: `${data.mensaje ?? 'Operación completada.'} Se descargaron los 3 archivos.`,
      codigo: '',
      pasos: regenerar
        ? [
            'Guarda la nueva llave privada en un lugar seguro y elimina la anterior.',
            'Reemplaza el certificado de administrador anterior donde se haya distribuido.',
            'Vuelve a emitir los certificados de usuario firmados con el certificado anterior.',
            'Las firmas previas deberán verificarse de nuevo con la cadena nueva.'
          ]
        : [
            'Guarda la llave privada en un lugar seguro; no se podrá volver a descargar.',
            'Distribuye el certificado (.crt) a quienes deban confiar en la cadena.',
            'Ya puedes emitir certificados de usuario y firmar documentos.'
          ]
    }
  } catch {
    alerta.value = {
      tipo: 'advertencia',
      titulo: 'Certificado creado, pero la descarga falló',
      mensaje: 'Usa los botones de descarga de abajo antes de salir de esta página.',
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
    alerta.value = { tipo: 'error', titulo: 'Error de descarga', mensaje: `No se pudo descargar ${archivo.nombre}.`, codigo: 'ERROR_DESCARGA' }
  }
}

function limpiarArchivos() {
  archivosPendientes.value = []
}

function restablecerFormulario() {
  Object.assign(form, valoresIniciales())
  Object.keys(errores).forEach((k) => delete errores[k])
}

onMounted(cargarEstado)
onBeforeUnmount(() => {
  controladorEstado?.abort()
  limpiarArchivos()
})
</script>

<template>
  <section class="admin">
    <header class="admin__encabezado">
      <h1>Panel de administrador</h1>
      <p>Gestión del certificado autofirmado del administrador (raíz de la cadena de confianza).</p>
    </header>

    <AlertaMensaje
      v-if="alerta"
      :tipo="alerta.tipo"
      :titulo="alerta.titulo"
      :mensaje="alerta.mensaje"
      :codigo="alerta.codigo"
      @cerrar="alerta = null"
    >
      <ol v-if="alerta.pasos?.length" class="admin__pasos">
        <li v-for="paso in alerta.pasos" :key="paso">{{ paso }}</li>
      </ol>
    </AlertaMensaje>

    <!-- Estado del certificado -->
    <article class="tarjeta">
      <div class="tarjeta__cabecera">
        <h2>Estado del certificado</h2>
        <button type="button" class="btn btn--enlace" :disabled="cargandoEstado || procesando" @click="cargarEstado">
          Actualizar
        </button>
      </div>

      <SpinnerCarga v-if="cargandoEstado" texto="Consultando estado…" />

      <AlertaMensaje
        v-else-if="errorEstado"
        tipo="error"
        titulo="No se pudo consultar el estado"
        :mensaje="errorEstado.mensaje"
        :codigo="errorEstado.codigo"
        :cerrable="false"
      >
        <button type="button" class="btn btn--secundario btn--chico" @click="cargarEstado">Reintentar</button>
      </AlertaMensaje>

      <template v-else-if="estado">
        <p class="insignia" :class="existeCertificado ? 'insignia--ok' : 'insignia--pendiente'">
          {{ existeCertificado ? 'Certificado de administrador activo' : 'Aún no existe certificado de administrador' }}
        </p>

        <dl v-if="existeCertificado && estado.certificado" class="detalles">
          <dt>Sujeto</dt><dd>{{ estado.certificado.sujeto ?? '—' }}</dd>
          <dt>Emisor</dt><dd>{{ estado.certificado.emisor ?? '—' }}</dd>
          <dt>Número de serie</dt><dd class="mono">{{ estado.certificado.numeroSerie ?? '—' }}</dd>
          <dt>Huella SHA-256</dt><dd class="mono">{{ estado.certificado.huellaSha256 ?? '—' }}</dd>
          <dt>Válido desde</dt><dd>{{ formatearFecha(estado.certificado.validoDesde) }}</dd>
          <dt>Válido hasta</dt><dd>{{ formatearFecha(estado.certificado.validoHasta) }}</dd>
        </dl>
        <p v-else-if="!existeCertificado" class="texto-tenue">
          Genera el certificado de administrador para poder emitir certificados de usuario y firmar documentos.
        </p>
      </template>
    </article>

    <!-- Formulario -->
    <article class="tarjeta">
      <h2>{{ existeCertificado ? 'Regenerar certificado' : 'Generar certificado' }}</h2>

      <form class="formulario" novalidate @submit.prevent="alEnviar">
        <fieldset :disabled="procesando || cargandoEstado || !!errorEstado">
          <div class="campo campo--completo">
            <label for="cn">Nombre común (CN) *</label>
            <input id="cn" v-model="form.commonName" type="text" maxlength="64" placeholder="Administrador SSL" :aria-invalid="!!errores.commonName" />
            <small v-if="errores.commonName" class="error">{{ errores.commonName }}</small>
          </div>

          <div class="campo">
            <label for="o">Organización (O) *</label>
            <input id="o" v-model="form.organizacion" type="text" maxlength="64" :aria-invalid="!!errores.organizacion" />
            <small v-if="errores.organizacion" class="error">{{ errores.organizacion }}</small>
          </div>

          <div class="campo">
            <label for="ou">Unidad organizacional (OU)</label>
            <input id="ou" v-model="form.unidadOrganizacional" type="text" maxlength="64" />
          </div>

          <div class="campo">
            <label for="l">Localidad (L)</label>
            <input id="l" v-model="form.localidad" type="text" maxlength="64" />
          </div>

          <div class="campo">
            <label for="st">Estado (ST)</label>
            <input id="st" v-model="form.estado" type="text" maxlength="64" />
          </div>

          <div class="campo">
            <label for="c">País (C) *</label>
            <input id="c" v-model="form.pais" type="text" maxlength="2" class="mayus" :aria-invalid="!!errores.pais" />
            <small v-if="errores.pais" class="error">{{ errores.pais }}</small>
          </div>

          <div class="campo">
            <label for="correo">Correo electrónico</label>
            <input id="correo" v-model="form.correo" type="email" :aria-invalid="!!errores.correo" />
            <small v-if="errores.correo" class="error">{{ errores.correo }}</small>
          </div>

          <div class="campo">
            <label for="dias">Días de validez *</label>
            <input id="dias" v-model.number="form.diasValidez" type="number" min="1" max="3650" :aria-invalid="!!errores.diasValidez" />
            <small v-if="errores.diasValidez" class="error">{{ errores.diasValidez }}</small>
          </div>

          <div class="campo">
            <label for="llave">Tamaño de llave RSA *</label>
            <select id="llave" v-model.number="form.tamanoLlave" :aria-invalid="!!errores.tamanoLlave">
              <option v-for="t in TAMANOS_LLAVE" :key="t" :value="t">{{ t }} bits</option>
            </select>
            <small v-if="errores.tamanoLlave" class="error">{{ errores.tamanoLlave }}</small>
          </div>
        </fieldset>

        <div class="formulario__acciones">
          <button type="button" class="btn btn--secundario" :disabled="procesando" @click="restablecerFormulario">
            Limpiar
          </button>
          <button
            type="submit"
            class="btn"
            :class="existeCertificado ? 'btn--peligro' : 'btn--primario'"
            :disabled="procesando || cargandoEstado || !!errorEstado"
          >
            <SpinnerCarga v-if="procesando && !mostrarModal" :tamano="16" texto="" en-linea />
            {{ procesando ? 'Generando…' : textoBoton }}
          </button>
        </div>
      </form>
    </article>

    <!-- Descargas pendientes (solo memoria) -->
    <article v-if="archivosPendientes.length" class="tarjeta tarjeta--aviso">
      <h2>Archivos generados</h2>
      <p class="texto-tenue">
        Si alguna descarga no se completó, descárgala aquí. Estos archivos no se guardan en el navegador y
        se descartan al salir de la página.
      </p>
      <ul class="descargas">
        <li v-for="archivo in archivosPendientes" :key="archivo.nombre">
          <span class="mono">{{ archivo.nombre }}</span>
          <button type="button" class="btn btn--secundario btn--chico" @click="descargarUno(archivo)">Descargar</button>
        </li>
      </ul>
      <button type="button" class="btn btn--primario btn--chico" @click="limpiarArchivos">
        Ya los guardé, descartar de memoria
      </button>
    </article>

    <ModalAdvertencia
      :visible="mostrarModal"
      titulo="Regenerar certificado de administrador"
      texto-confirmar="Sí, regenerar"
      texto-confirmacion="Entiendo que el certificado y la llave actuales quedarán invalidados."
      :procesando="procesando"
      @cancelar="mostrarModal = false"
      @confirmar="ejecutarGeneracion(true)"
    >
      <p>Ya existe un certificado de administrador. Al regenerarlo:</p>
      <ul>
        <li>Se crean <strong>nuevas llaves</strong> y la llave privada actual deja de ser válida.</li>
        <li>Se <strong>invalida la cadena de confianza</strong>: los certificados de usuario emitidos con el certificado anterior ya no se validarán.</li>
        <li>Las firmas verificadas con el certificado anterior no podrán validarse contra el nuevo.</li>
      </ul>
      <p><strong>Después deberás:</strong> resguardar la nueva llave privada, distribuir el nuevo certificado y volver a emitir los certificados de usuario.</p>
    </ModalAdvertencia>
  </section>
</template>

<style scoped>
.admin { max-width: 900px; margin: 0 auto; padding: 1.5rem 1rem 3rem; color: #0f172a; }
.admin__encabezado h1 { margin: 0 0 .25rem; }
.admin__encabezado p { margin: 0 0 1.5rem; color: #475569; }
.admin__pasos { margin: .5rem 0 0; padding-left: 1.2rem; }

.tarjeta { background: #fff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 1.25rem; margin-bottom: 1.25rem; }
.tarjeta--aviso { border-color: #fcd34d; background: #fffdf5; }
.tarjeta h2 { margin: 0 0 1rem; font-size: 1.15rem; }
.tarjeta__cabecera { display: flex; justify-content: space-between; align-items: center; }

.insignia { display: inline-block; padding: .35rem .75rem; border-radius: 999px; font-weight: 600; font-size: .9rem; margin: 0 0 1rem; }
.insignia--ok { background: #dcfce7; color: #166534; }
.insignia--pendiente { background: #fef3c7; color: #92400e; }

.detalles { display: grid; grid-template-columns: max-content 1fr; gap: .4rem 1rem; margin: 0; }
.detalles dt { font-weight: 600; color: #475569; }
.detalles dd { margin: 0; word-break: break-all; }
.mono { font-family: ui-monospace, Consolas, monospace; font-size: .85rem; }
.texto-tenue { color: #64748b; }

.formulario fieldset { border: none; padding: 0; margin: 0; display: grid; grid-template-columns: repeat(2, 1fr); gap: 1rem; }
.campo { display: flex; flex-direction: column; gap: .3rem; }
.campo--completo { grid-column: 1 / -1; }
.campo label { font-weight: 600; font-size: .9rem; }
.campo input, .campo select { padding: .55rem .7rem; border: 1px solid #cbd5e1; border-radius: 6px; font: inherit; }
.campo input:focus, .campo select:focus { outline: 2px solid #93c5fd; border-color: #2563eb; }
.campo [aria-invalid='true'] { border-color: #dc2626; }
.mayus { text-transform: uppercase; }
.error { color: #b91c1c; font-size: .8rem; }
.formulario__acciones { display: flex; justify-content: flex-end; gap: .75rem; margin-top: 1.25rem; }

.descargas { list-style: none; padding: 0; margin: 0 0 1rem; display: grid; gap: .5rem; }
.descargas li { display: flex; justify-content: space-between; align-items: center; gap: 1rem; }

.btn { display: inline-flex; align-items: center; gap: .5rem; padding: .6rem 1.2rem; border: none; border-radius: 6px; font-weight: 600; cursor: pointer; }
.btn:disabled { opacity: .55; cursor: not-allowed; }
.btn--primario { background: #2563eb; color: #fff; }
.btn--peligro { background: #dc2626; color: #fff; }
.btn--secundario { background: #e2e8f0; color: #0f172a; }
.btn--enlace { background: none; color: #2563eb; padding: .25rem .5rem; }
.btn--chico { padding: .35rem .8rem; font-size: .85rem; }

@media (max-width: 640px) {
  .formulario fieldset { grid-template-columns: 1fr; }
  .detalles { grid-template-columns: 1fr; }
}
</style>
