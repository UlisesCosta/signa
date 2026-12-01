<template>
  <section class="view" :class="{ 'view--panel': confirmado }">
    <div class="view-contenido">
    <h1>Solicitud de empleo</h1>
    <p class="texto-suave">
      Completa el formulario, adjunta tu llave privada y tu certificado, y firma la solicitud.
    </p>


    <form novalidate @submit.prevent="alEnviar(enviar)">
      <h2 class="bloque-titulo">Datos de la solicitud</h2>

      <BaseField label="Puesto" requerido :error="errorVisible.puesto">
        <template #default="{ id, errorId, invalido }">
          <BaseInput
            v-model="datos.puesto"
            :id="id"
            name="puesto"
            type="text"
            placeholder="Desarrollador backend"
            :invalido="invalido"
            :aria-describedby="errorVisible.puesto ? errorId : undefined"
            @blur="marcarTocado('puesto')"
          />
        </template>
      </BaseField>

      <BaseField label="Empresa" requerido :error="errorVisible.empresa">
        <template #default="{ id, errorId, invalido }">
          <BaseInput
            v-model="datos.empresa"
            :id="id"
            name="empresa"
            type="text"
            placeholder="ACME"
            :invalido="invalido"
            :aria-describedby="errorVisible.empresa ? errorId : undefined"
            @blur="marcarTocado('empresa')"
          />
        </template>
      </BaseField>

      <BaseField label="Experiencia" requerido :error="errorVisible.experiencia">
        <template #default="{ id, errorId, invalido }">
          <BaseTextarea
            v-model="datos.experiencia"
            :id="id"
            name="experiencia"
            :rows="3"
            placeholder="3 años desarrollando APIs en Laravel…"
            :invalido="invalido"
            :aria-describedby="errorVisible.experiencia ? errorId : undefined"
            @blur="marcarTocado('experiencia')"
          />
        </template>
      </BaseField>

      <BaseField label="Mensaje (opcional)">
        <template #default="{ id }">
          <BaseTextarea v-model="datos.mensaje" :id="id" name="mensaje" :rows="2" />
        </template>
      </BaseField>

      <h2 class="bloque-titulo">Tus credenciales</h2>

      <div class="field">
        <label>Llave privada <span class="req">*</span></label>
        <BaseFileDrop
          v-model="llavePrivada"
          accept=".key,.pem"
          titulo="Arrastra tu llave privada o haz clic para elegirla"
          ayuda="Se usará al firmar esta solicitud."
        />
      </div>

      <div class="field">
        <label>Certificado <span class="req">*</span></label>
        <BaseFileDrop
          v-model="certificado"
          accept=".pem,.crt"
          titulo="Arrastra tu certificado o haz clic para elegirlo"
        />
      </div>

      <BaseButton
        type="submit"
        :disabled="!esValido || !credencialesListas"
        :cargando="cargando"
        texto="Firmar y enviar"
      />

      <div ref="alertaRef" class="alerta-ancla">
        <BaseAlert
          :mensaje="alerta.mensaje"
          :tipo="alerta.tipo"
          :pasos="alerta.pasos"
          cerrable
          @cerrar="cerrarAlerta"
        />
      </div>
    </form>
    </div>

    <div ref="panelRef" class="panel-ancla">
      <PanelEntregables :visible="confirmado" titulo="Solicitud enviada">
        <p class="panel-nota">
          Tu solicitud de empleo se firmó y se guardó correctamente.
        </p>
      </PanelEntregables>
    </div>
  </section>
</template>

<script setup>
import { computed, nextTick, reactive, ref } from 'vue'
import { api } from '@/services/api'
import { useFormularioValidado } from '@/composables/useFormularioValidado'
import { traducirError } from '@/utils/mensajesError'
import PanelEntregables from '@/components/PanelEntregables.vue'
import BaseAlert from '@/components/BaseAlert.vue'
import BaseField from '@/components/BaseField.vue'
import BaseInput from '@/components/BaseInput.vue'
import BaseTextarea from '@/components/BaseTextarea.vue'
import BaseButton from '@/components/BaseButton.vue'
import BaseFileDrop from '@/components/BaseFileDrop.vue'

const { datos, errorVisible, esValido, marcarTocado, reiniciar, alEnviar } = useFormularioValidado(
  { puesto: '', empresa: '', experiencia: '', mensaje: '' },
  {
    puesto: [{ validar: (v) => v.trim().length > 0, mensaje: 'El puesto es obligatorio' }],
    empresa: [{ validar: (v) => v.trim().length > 0, mensaje: 'La empresa es obligatoria' }],
    experiencia: [
      { validar: (v) => v.trim().length > 0, mensaje: 'Describe tu experiencia' },
    ],
  },
)

const llavePrivada = ref(null)
const certificado = ref(null)
const cargando = ref(false)
const alerta = reactive({ mensaje: '', tipo: 'info', pasos: [] })
const alertaRef = ref(null)
const panelRef = ref(null)
const confirmado = ref(false)

async function mostrarResultado() {
  await nextTick()
  const destino = confirmado.value ? panelRef.value : alertaRef.value
  destino?.scrollIntoView({ behavior: 'smooth', block: 'center' })
}

const credencialesListas = computed(() => Boolean(llavePrivada.value && certificado.value))

function cerrarAlerta() {
  alerta.mensaje = ''
  alerta.pasos = []
}

function datosFormulario() {
  return {
    puesto: datos.puesto,
    empresa: datos.empresa,
    experiencia: datos.experiencia,
    ...(datos.mensaje ? { mensaje: datos.mensaje } : {}),
  }
}

async function enviar() {
  cerrarAlerta()
  confirmado.value = false
  const formData = new FormData()
  formData.append('datos', JSON.stringify(datosFormulario()))
  formData.append('llave_privada', llavePrivada.value)
  formData.append('certificado', certificado.value)

  cargando.value = true
  try {
    await api.crearSolicitud(formData)
    confirmado.value = true
    limpiar()
    await mostrarResultado()
  } catch (error) {
    alerta.tipo = 'error'
    Object.assign(alerta, traducirError(error, 'Ocurrió un error al enviar la solicitud.'))
    await mostrarResultado()
  } finally {
    cargando.value = false
  }
}

function limpiar() {
  reiniciar()
  llavePrivada.value = null
  certificado.value = null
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

.bloque-titulo {
  font-size: 12px;
  font-weight: 700;
  letter-spacing: 0.1em;
  text-transform: uppercase;
  color: var(--color-tinta-suave);
  margin: var(--esp-6) 0 var(--esp-3);
}

.alerta-ancla {
  scroll-margin-top: var(--esp-6);
}

.panel-ancla {
  scroll-margin-top: var(--esp-6);
}
</style>