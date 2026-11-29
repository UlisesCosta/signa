<script setup>
import { ref, computed, shallowRef, onMounted, onBeforeUnmount } from 'vue'
import { obtenerEstadoAdmin, generarCertificadoAdmin } from '@/services/adminService'
import { ApiError } from '@/api/httpClient'
import { descargarArchivosBase64, descargarBase64 } from '@/utils/descargarArchivo'
import { useFormularioValidado } from '@/composables/useFormularioValidado'
import BaseButton from '@/components/BaseButton.vue'
import BaseField from '@/components/BaseField.vue'
import BaseInput from '@/components/BaseInput.vue'
import BaseSelect from '@/components/BaseSelect.vue'
import BaseAlert from '@/components/BaseAlert.vue'
import BaseSpinner from '@/components/BaseSpinner.vue'
import BaseBadge from '@/components/BaseBadge.vue'
import BannerLlaveEfimera from '@/components/BannerLlaveEfimera.vue'
import ModalAdvertencia from '@/components/ModalAdvertencia.vue'

const TAMANOS_LLAVE = [2048, 3072, 4096]
const OPCIONES_LLAVE = TAMANOS_LLAVE.map((t) => ({ value: t, label: `${t} bits` }))
const CODIGOS_DESINCRONIZADOS = ['CERT_ADMIN_EXISTENTE', 'SIN_CERT_ADMIN']

// Traducción de códigos de la API a texto; si no hay traducción se usa el mensaje del servidor
const MENSAJES_CODIGO = {
  SIN_CERT_ADMIN: 'Aún no existe un certificado de administrador.',
  CERT_ADMIN_EXISTENTE: 'Ya existe un certificado de administrador. Confirma la regeneración para reemplazarlo.',
  DATOS_INVALIDOS: 'Los datos del certificado son inválidos. Revisa los campos marcados.',
  ERROR_RED: 'No se pudo conectar con el servidor. Verifica que la API esté en ejecución.',
  RESPUESTA_INCOMPLETA: 'El servidor no devolvió los 3 archivos esperados.',
  RESPUESTA_INVALIDA: 'La respuesta del servidor no tiene un formato válido.'
}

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

const reglas = {
  commonName: [
    { validar: (v) => !!String(v).trim(), mensaje: 'El nombre común (CN) es obligatorio.' },
    { validar: (v) => String(v).trim().length <= 64, mensaje: 'Máximo 64 caracteres.' }
  ],
  organizacion: [{ validar: (v) => !!String(v).trim(), mensaje: 'La organización es obligatoria.' }],
  pais: [{ validar: (v) => /^[A-Za-z]{2}$/.test(String(v).trim()), mensaje: 'Usa el código ISO de 2 letras (p. ej. MX).' }],
  correo: [{
    validar: (v) => !String(v).trim() || /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(String(v).trim()),
    mensaje: 'Correo electrónico no válido.'
  }],
  diasValidez: [{
    validar: (v) => Number.isInteger(Number(v)) && Number(v) >= 1 && Number(v) <= 3650,
    mensaje: 'Debe ser un entero entre 1 y 3650.'
  }],
  tamanoLlave: [{ validar: (v) => TAMANOS_LLAVE.includes(Number(v)), mensaje: 'Tamaño de llave no permitido.' }]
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

let controladorEstado = null

function normalizarError(err, mensajePorDefecto) {
  if (err instanceof ApiError) {
    return { codigo: err.codigo, mensaje: MENSAJES_CODIGO[err.codigo] ?? err.mensaje }
  }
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
    data = await generarCertificadoAdmin(construirPayload(regenerar))
    const archivos = Array.isArray(data.archivos) ? data.archivos : []
    if (archivos.length !== 3 || archivos.some((a) => !a?.nombre || !a?.contenidoBase64)) {
      throw new ApiError({ codigo: 'RESPUESTA_INCOMPLETA', mensaje: MENSAJES_CODIGO.RESPUESTA_INCOMPLETA })
    }
    archivosPendientes.value = archivos
    estado.value = { existe: true, certificado: data.certificado ?? null }
  } catch (err) {
    const { codigo, mensaje } = normalizarError(err, 'Ocurrió un error inesperado al generar el certificado.')
    alerta.value = {
      tipo: 'error',
      mensaje: `${regenerar ? 'No se pudo regenerar el certificado.' : 'No se pudo generar el certificado.'} ${mensaje}`,
      codigo
    }
    procesando.value = false
    if (CODIGOS_DESINCRONIZADOS.includes(codigo)) cargarEstado()
    return
  }

  try {
    await descargarArchivosBase64(archivosPendientes.value)
    alerta.value = {
      tipo: 'exito',
      mensaje: `${data.mensaje ?? 'Operación completada.'} Se descargaron los 3 archivos.`,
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
onBeforeUnmount(() => {
  controladorEstado?.abort()
  limpiarArchivos()
})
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
            :texto="existeCertificado ? 'Certificado de administrador activo' : 'Aún no existe certificado de administrador'"
          />

          <dl v-if="existeCertificado && estado.certificado" class="detalles">
            <dt>Sujeto</dt><dd>{{ estado.certificado.sujeto ?? '—' }}</dd>
            <dt>Emisor</dt>
            <dd class="detalles__emisor">
              {{ estado.certificado.emisor ?? '—' }}
              <BaseBadge tipo="laton" texto="Autofirmado" />
            </dd>
            <dt>Número de serie</dt><dd><code class="dato">{{ estado.certificado.numeroSerie ?? '—' }}</code></dd>
            <dt>Huella SHA-256</dt><dd><code class="dato">{{ estado.certificado.huellaSha256 ?? '—' }}</code></dd>
            <dt>Válido desde</dt><dd>{{ formatearFecha(estado.certificado.validoDesde) }}</dd>
            <dt>Válido hasta</dt><dd>{{ formatearFecha(estado.certificado.validoHasta) }}</dd>
          </dl>
          <p v-else-if="!existeCertificado" class="texto-suave">
            Genera el certificado de administrador para poder emitir certificados de usuario y firmar documentos.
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
          <BaseField class="campo--completo" label="Nombre común (CN)" requerido :error="errorVisible.commonName">
            <template #default="{ id, errorId, invalido }">
              <BaseInput :id="id" v-model="form.commonName" name="commonName" maxlength="64" placeholder="Administrador Signa"
                :invalido="invalido" :aria-describedby="errorId" @blur="marcarTocado('commonName')" />
            </template>
          </BaseField>

          <BaseField label="Organización (O)" requerido :error="errorVisible.organizacion">
            <template #default="{ id, errorId, invalido }">
              <BaseInput :id="id" v-model="form.organizacion" name="organizacion" maxlength="64"
                :invalido="invalido" :aria-describedby="errorId" @blur="marcarTocado('organizacion')" />
            </template>
          </BaseField>

          <BaseField label="Unidad organizacional (OU)">
            <template #default="{ id }">
              <BaseInput :id="id" v-model="form.unidadOrganizacional" name="unidadOrganizacional" maxlength="64" />
            </template>
          </BaseField>

          <BaseField label="Localidad (L)">
            <template #default="{ id }">
              <BaseInput :id="id" v-model="form.localidad" name="localidad" maxlength="64" />
            </template>
          </BaseField>

          <BaseField label="Estado (ST)">
            <template #default="{ id }">
              <BaseInput :id="id" v-model="form.estado" name="estado" maxlength="64" />
            </template>
          </BaseField>

          <BaseField label="País (C)" requerido ayuda="Código ISO de 2 letras." :error="errorVisible.pais">
            <template #default="{ id, errorId, helpId, invalido }">
              <BaseInput :id="id" v-model="form.pais" name="pais" maxlength="2" class="mayus"
                :invalido="invalido" :aria-describedby="`${helpId} ${errorId}`" @blur="marcarTocado('pais')" />
            </template>
          </BaseField>

          <BaseField label="Correo electrónico" :error="errorVisible.correo">
            <template #default="{ id, errorId, invalido }">
              <BaseInput :id="id" v-model="form.correo" name="correo" type="email"
                :invalido="invalido" :aria-describedby="errorId" @blur="marcarTocado('correo')" />
            </template>
          </BaseField>

          <BaseField label="Días de validez" requerido :error="errorVisible.diasValidez">
            <template #default="{ id, errorId, invalido }">
              <BaseInput :id="id" v-model="form.diasValidez" name="diasValidez" type="number" min="1" max="3650"
                :invalido="invalido" :aria-describedby="errorId" @blur="marcarTocado('diasValidez')" />
            </template>
          </BaseField>

          <BaseField label="Tamaño de llave RSA" requerido :error="errorVisible.tamanoLlave">
            <template #default="{ id, errorId, invalido }">
              <BaseSelect :id="id" v-model="form.tamanoLlave" name="tamanoLlave" :opciones="OPCIONES_LLAVE"
                :invalido="invalido" :aria-describedby="errorId" @blur="marcarTocado('tamanoLlave')" />
            </template>
          </BaseField>
        </fieldset>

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
          La llave privada solo existe en esta pestaña: guárdala ahora. No se almacena en el navegador y se descarta al salir.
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
        <li>Se crean <strong>nuevas llaves</strong> y la llave privada actual deja de ser válida.</li>
        <li>Se <strong>invalida la cadena de confianza</strong>: los certificados de usuario emitidos con el certificado anterior ya no se validarán.</li>
        <li>Las firmas verificadas con el certificado anterior no podrán validarse contra el nuevo.</li>
      </ul>
      <p><strong>Después deberás:</strong> resguardar la nueva llave privada, distribuir el nuevo certificado y volver a emitir los certificados de usuario.</p>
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
.detalles__emisor { display: flex; flex-wrap: wrap; align-items: center; gap: var(--esp-2); }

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
.mayus { text-transform: uppercase; }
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
  .panel-admin { margin: var(--esp-4) var(--esp-4); padding: var(--esp-4); }
  .formulario fieldset { grid-template-columns: 1fr; }
  .detalles { grid-template-columns: 1fr; }
}
</style>