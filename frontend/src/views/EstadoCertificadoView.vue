<template>
  <section class="view" :class="{ 'view--panel': Boolean(certificado) }">
    <div class="view-contenido">
    <h1>Estado del certificado</h1>
    <p class="texto-suave">
      Consulta con tu folio y descarga el certificado firmado por el administrador.
    </p>


    <form class="form-consulta" novalidate @submit.prevent="alEnviar(consultar)">
      <BaseField label="Folio" requerido :error="errorVisible.folio">
        <template #default="{ id, errorId, helpId, invalido }">
          <BaseInput
            v-model="datos.folio"
            :id="id"
            name="folio"
            type="text"
            placeholder="9f2c0a7e51b34d8c8a1e6f0b7d3c2a44"
            :invalido="invalido"
            :aria-describedby="errorVisible.folio ? errorId : helpId"
            @blur="marcarTocado('folio')"
          />
        </template>
      </BaseField>

      <BaseField label="Nombre" requerido :error="errorVisible.nombre">
        <template #default="{ id, errorId, helpId, invalido }">
          <BaseInput
            v-model="datos.nombre"
            :id="id"
            name="nombre"
            type="text"
            autocomplete="name"
            placeholder="Ana Torres"
            :invalido="invalido"
            :aria-describedby="errorVisible.nombre ? errorId : helpId"
            @blur="marcarTocado('nombre')"
          />
        </template>
      </BaseField>

      <BaseField label="Correo electrónico" requerido :error="errorVisible.correo">
        <template #default="{ id, errorId, helpId, invalido }">
          <BaseInput
            v-model="datos.correo"
            :id="id"
            name="correo"
            type="email"
            autocomplete="email"
            placeholder="ana@empresa.com"
            :invalido="invalido"
            :aria-describedby="errorVisible.correo ? errorId : helpId"
            @blur="marcarTocado('correo')"
          />
        </template>
      </BaseField>

      <BaseButton
        type="submit"
        :disabled="!esValido"
        :cargando="cargando"
        texto="Consultar certificado"
      />

      <div ref="alertaRef" class="alerta-ancla">
        <BaseAlert
          :mensaje="alerta.mensaje"
          :tipo="alerta.tipo"
          cerrable
          @cerrar="alerta.mensaje = ''"
        />
      </div>
    </form>
    </div>

    <div ref="panelRef" class="panel-ancla">
      <PanelEntregables :visible="Boolean(certificado)" titulo="Certificado listo">
        <div class="panel-item">
          <code class="panel-dato">{{ NOMBRE_CERTIFICADO }}</code>
          <BaseButton variante="secundario" texto="Descargar" @click="descargar" />
        </div>
        <p class="panel-nota">
          Tu certificado está listo. Descárgalo y verifica que fue firmado por el
          administrador.
        </p>
      </PanelEntregables>
    </div>
  </section>
</template>

<script setup>
import { nextTick, reactive, ref } from 'vue'
import { api } from '@/services/api'
import { useFormularioValidado } from '@/composables/useFormularioValidado'
import { descargarBase64 } from '@/utils/descargas'
import PanelEntregables from '@/components/PanelEntregables.vue'
import BaseAlert from '@/components/BaseAlert.vue'
import BaseField from '@/components/BaseField.vue'
import BaseInput from '@/components/BaseInput.vue'
import BaseButton from '@/components/BaseButton.vue'

const { datos, errorVisible, esValido, marcarTocado, alEnviar } = useFormularioValidado(
  { folio: '', nombre: '', correo: '' },
  {
    folio: [
      { validar: (v) => v.trim().length >= 4, mensaje: 'El folio debe tener al menos 4 caracteres' },
    ],
    nombre: [
      { validar: (v) => v.trim().length >= 3, mensaje: 'El nombre debe tener al menos 3 caracteres' },
    ],
    correo: [
      { validar: (v) => v.length > 0, mensaje: 'El correo es obligatorio' },
      { validar: (v) => /^(?!\.)(?!.*\.\.)([A-Za-z0-9_'+\-.]+[A-Za-z0-9_+\-]?)@([A-Za-z0-9](?:[A-Za-z0-9-]*[A-Za-z0-9])?\.)+[A-Za-z]{2,}$/.test(v), mensaje: 'Usa el formato nombre@dominio.com' },
      { validar: (v) => v.length <= 255, mensaje: 'El correo no puede tener más de 255 caracteres' },
    ],
  },
)

const cargando = ref(false)
const certificado = ref('')
const alerta = reactive({ mensaje: '', tipo: 'info' })
const alertaRef = ref(null)
const panelRef = ref(null)

async function mostrarResultado() {
  await nextTick()
  const destino = certificado.value ? panelRef.value : alertaRef.value
  destino?.scrollIntoView({ behavior: 'smooth', block: 'center' })
}

// El certificado se entrega en .crt, igual que el del administrador: es el
// formato que reconocen los sistemas operativos al importar una CA.
const NOMBRE_CERTIFICADO = 'usuario_certificado.crt'
const MIME_CERTIFICADO = 'application/x-x509-ca-cert'

const MENSAJES = {
  SOLICITUD_PENDIENTE:
    'Tu certificado sigue pendiente de firma. Vuelve más tarde con el mismo folio.',
  FOLIO_INVALIDO: 'El folio no es válido. Revisa el folio y los datos del titular.',
  FOLIO_CADUCADO: 'El folio ya fue usado. Solicita uno nuevo para descargar el certificado.',
  CERTIFICADO_NO_DISPONIBLE:
    'Tu solicitud está firmada, pero no se encontró el certificado. Avisa al administrador.',
  CERTIFICADO_NO_VIGENTE:
    'El administrador regeneró su llave después de firmar tu certificado, así que ese archivo ya no sirve. Solicita un certificado nuevo para obtener uno firmado con la llave vigente.',
}

function traducirError(error) {
  const codigo = error?.codigo
  if (codigo && MENSAJES[codigo]) return MENSAJES[codigo]
  return error?.message || 'No se pudo consultar el certificado.'
}

async function consultar() {
  cargando.value = true
  certificado.value = ''
  alerta.mensaje = ''
  try {
    const respuesta = await api.descargarCertificado({
      folio: datos.folio,
      nombre: datos.nombre,
      correo: datos.correo,
    })
    certificado.value = respuesta?.archivos?.certificado || ''
    alerta.tipo = 'exito'
    alerta.mensaje = respuesta?.mensaje || 'Certificado listo para descargar.'
    if (certificado.value) descargar()
  } catch (error) {
    alerta.tipo = 'error'
    alerta.mensaje = traducirError(error)
  } finally {
    cargando.value = false
    await mostrarResultado()
  }
}

function descargar() {
  if (!certificado.value) {
    alerta.tipo = 'aviso'
    alerta.mensaje =
      'El certificado ya se descargó y el folio no se puede reutilizar. Si perdiste el archivo, solicitá un certificado nuevo.'
    return
  }

  try {
    descargarBase64(certificado.value, NOMBRE_CERTIFICADO, MIME_CERTIFICADO)
  } catch {
    alerta.tipo = 'aviso'
    alerta.mensaje =
      'El certificado está listo pero la descarga no se inició. Usá el botón "Descargar certificado".'
  }
}
</script>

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

.form-consulta {
  display: grid;
  gap: var(--esp-4);
  max-width: 720px;
}

.alerta-ancla {
  scroll-margin-top: var(--esp-6);
}

.panel-ancla {
  scroll-margin-top: var(--esp-6);
}

/* Sin panel visible el ancla no debe ocupar una fila del grid. */
.view:not(.view--panel) .panel-ancla {
  display: none;
}
</style>