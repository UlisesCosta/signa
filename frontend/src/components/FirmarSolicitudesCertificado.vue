<script setup>
import { ref, watch, onMounted, onBeforeUnmount } from 'vue'
import { api } from '@/services/api'
import BaseButton from '@/components/BaseButton.vue'
import BaseAlert from '@/components/BaseAlert.vue'
import BaseSpinner from '@/components/BaseSpinner.vue'
import BaseBadge from '@/components/BaseBadge.vue'
import BaseFileDrop from '@/components/BaseFileDrop.vue'
import BannerLlaveEfimera from '@/components/BannerLlaveEfimera.vue'

const props = defineProps({
  existeCertificado: { type: Boolean, default: false }
})

// Nombre del campo del archivo en el FormData de POST /api/admin/solicitudes-certificado/{id}/firmar
const CAMPO_LLAVE = 'llave_privada'

const MENSAJES_CODIGO = {
  SIN_CERT_ADMIN: 'Primero genera el certificado de administrador; sin él no se pueden firmar solicitudes.',
  SOLICITUD_NO_ENCONTRADA: 'Esa solicitud ya no existe. Se actualizó la lista.',
  SOLICITUD_YA_FIRMADA: 'Esa solicitud ya fue firmada. Se actualizó la lista.',
  ERROR_RED: 'No se pudo conectar con el servidor. Verifica que la API esté en ejecución.'
}

const solicitudes = ref([])
const cargando = ref(false)
const errorLista = ref(null)
const alerta = ref(null)
const seleccionadaId = ref(null)
const firmandoId = ref(null)
// La llave solo vive en esta variable mientras se firma; nunca se guarda en el navegador
const llave = ref(null)

function normalizarError(err, mensajePorDefecto) {
  if (err?.codigo) return { codigo: err.codigo, mensaje: MENSAJES_CODIGO[err.codigo] ?? err.message ?? mensajePorDefecto }
  if (err instanceof TypeError) return { codigo: 'ERROR_RED', mensaje: MENSAJES_CODIGO.ERROR_RED }
  return { codigo: 'ERROR_INESPERADO', mensaje: mensajePorDefecto }
}

function formatearFecha(iso) {
  if (!iso) return '—'
  const fecha = new Date(iso)
  return Number.isNaN(fecha.getTime()) ? iso : fecha.toLocaleString('es-MX', { dateStyle: 'medium', timeStyle: 'short' })
}

async function cargarSolicitudes() {
  cargando.value = true
  errorLista.value = null
  try {
    const data = await api.listarSolicitudesCertificado()
    solicitudes.value = Array.isArray(data?.solicitudes) ? data.solicitudes : []
  } catch (err) {
    errorLista.value = normalizarError(err, 'No fue posible obtener las solicitudes de certificado.')
  } finally {
    cargando.value = false
  }
}

function descartarLlave() {
  llave.value = null
}

function seleccionar(id) {
  alerta.value = null
  descartarLlave()
  seleccionadaId.value = seleccionadaId.value === id ? null : id
}

async function firmar(solicitud) {
  if (!llave.value) {
    alerta.value = { tipo: 'error', mensaje: 'Carga tu llave privada de administrador para firmar.' }
    return
  }
  firmandoId.value = solicitud.id
  alerta.value = null

  const formData = new FormData()
  formData.append(CAMPO_LLAVE, llave.value)

  try {
    const data = await api.firmarSolicitudCertificado(solicitud.id, formData)
    solicitudes.value = solicitudes.value.filter((s) => s.id !== solicitud.id)
    seleccionadaId.value = null
    alerta.value = {
      tipo: 'exito',
      mensaje: `${data?.mensaje ?? 'Certificado firmado correctamente.'} ${solicitud.nombre} ya puede descargarlo con su folio${data?.folio ? ` (${data.folio})` : ''}.`
    }
  } catch (err) {
    const { codigo, mensaje } = normalizarError(err, 'No se pudo firmar la solicitud.')
    alerta.value = { tipo: 'error', mensaje, codigo }
    if (codigo === 'SOLICITUD_NO_ENCONTRADA' || codigo === 'SOLICITUD_YA_FIRMADA') cargarSolicitudes()
  } finally {
    // Se descarta la llave en éxito o error: no sobrevive a la operación
    descartarLlave()
    formData.delete(CAMPO_LLAVE)
    firmandoId.value = null
  }
}

watch(() => props.existeCertificado, (existe) => { if (existe) cargarSolicitudes() })
onMounted(cargarSolicitudes)
onBeforeUnmount(descartarLlave)
</script>

<template>
  <article class="tarjeta">
    <div class="tarjeta__cabecera">
      <h2>Firmar solicitudes de certificado</h2>
      <BaseButton variante="texto" texto="Actualizar" :disabled="cargando || !!firmandoId" @click="cargarSolicitudes" />
    </div>

    <div class="tarjeta__cuerpo">
      <BaseAlert v-if="!existeCertificado" tipo="aviso"
        mensaje="Necesitas un certificado de administrador vigente antes de firmar solicitudes." />

      <template v-if="alerta">
        <BaseAlert :tipo="alerta.tipo" :mensaje="alerta.mensaje" cerrable @cerrar="alerta = null" />
        <p v-if="alerta.codigo" class="codigo">Código: {{ alerta.codigo }}</p>
      </template>

      <BaseSpinner v-if="cargando" activo etiqueta="Cargando solicitudes…" />

      <template v-else-if="errorLista">
        <BaseAlert tipo="error" :mensaje="errorLista.mensaje" />
        <p class="codigo">Código: {{ errorLista.codigo }}</p>
        <BaseButton variante="secundario" texto="Reintentar" @click="cargarSolicitudes" />
      </template>

      <p v-else-if="!solicitudes.length" class="texto-suave">No hay solicitudes de certificado pendientes.</p>

      <ul v-else class="solicitudes">
        <li v-for="s in solicitudes" :key="s.id" class="solicitud" :class="{ 'solicitud--abierta': seleccionadaId === s.id }">
          <div class="solicitud__resumen">
            <div class="solicitud__datos">
              <div class="solicitud__titulo">
                <strong>{{ s.nombre }}</strong>
                <BaseBadge tipo="aviso" :texto="s.estado === 'pendiente' || !s.estado ? 'Pendiente' : s.estado" />
              </div>
              <span class="texto-suave">{{ s.organizacion }} · {{ s.correo }}</span>
              <span class="texto-suave">Solicitada el {{ formatearFecha(s.fecha) }}</span>
            </div>
            <BaseButton
              :variante="seleccionadaId === s.id ? 'secundario' : 'primario'"
              :texto="seleccionadaId === s.id ? 'Cancelar' : 'Firmar'"
              :disabled="!existeCertificado || !!firmandoId"
              @click="seleccionar(s.id)"
            />
          </div>

          <div v-if="seleccionadaId === s.id" class="solicitud__firma">
            <BannerLlaveEfimera>
              Tu llave privada solo se usa para esta firma: no se guarda en el servidor ni en el navegador.
            </BannerLlaveEfimera>
            <BaseFileDrop
              v-model="llave"
              accept=".key,.pem"
              titulo="Arrastra tu llave privada de administrador (.key)"
              ayuda="Es el archivo admin_llave_privada.key que descargaste al generar el certificado."
            />
            <div class="solicitud__acciones">
              <BaseButton
                variante="primario"
                texto="Firmar certificado"
                :cargando="firmandoId === s.id"
                :disabled="!llave"
                @click="firmar(s)"
              />
            </div>
          </div>
        </li>
      </ul>
    </div>
  </article>
</template>

<style scoped>
.tarjeta {
  background: var(--color-carta);
  border: 1px solid var(--color-borde);
  border-radius: var(--radio);
  box-shadow: var(--sombra-1);
  overflow: hidden;
}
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

.texto-suave { color: var(--color-tinta-suave); font-size: 14px; }
.codigo { margin: 0; font-family: var(--fuente-datos); font-size: 13px; color: var(--color-tinta-suave); }

.solicitudes { list-style: none; padding: 0; margin: 0; display: grid; gap: var(--esp-3); }
.solicitud { border: 1px solid var(--color-borde); border-radius: var(--radio-sm); }
.solicitud--abierta { border-color: var(--color-sello); background: var(--color-sello-tinte); }
.solicitud__resumen {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: var(--esp-3);
  padding: var(--esp-3) var(--esp-4);
}
.solicitud__datos { display: flex; flex-direction: column; gap: var(--esp-1); min-width: 0; }
.solicitud__titulo { display: flex; align-items: center; gap: var(--esp-2); color: var(--color-tinta); }
.solicitud__firma {
  display: flex;
  flex-direction: column;
  gap: var(--esp-3);
  padding: var(--esp-4);
  border-top: 1px solid var(--color-borde);
  background: var(--color-carta);
}
.solicitud__acciones { display: flex; justify-content: flex-end; }

@media (max-width: 640px) {
  .solicitud__resumen { flex-direction: column; align-items: stretch; }
}
</style>
