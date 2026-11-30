<template>
  <section class="view">
    <h1>Solicitud de empleo</h1>
    <p class="texto-suave">
      Completa el formulario, adjunta tu llave privada y tu certificado, y firma la solicitud.
    </p>

    <BannerLlaveEfimera />

    <BaseAlert :mensaje="alerta.mensaje" :tipo="alerta.tipo" cerrable @cerrar="alerta.mensaje = ''" />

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
          accept=".pem,.key"
          titulo="Arrastra tu llave privada o haz clic para elegirla"
          ayuda="Se usará al firmar y se descartará."
        />
      </div>

      <div class="field">
        <label>Certificado <span class="req">*</span></label>
        <BaseFileDrop
          v-model="certificado"
          accept=".pem,.crt,.cer"
          titulo="Arrastra tu certificado o haz clic para elegirlo"
        />
      </div>

      <BaseButton
        type="submit"
        :disabled="!esValido || !credencialesListas"
        :cargando="cargando"
        texto="Firmar y enviar"
      />
    </form>
  </section>
</template>

<script setup>
import { computed, reactive, ref } from 'vue'
import { api } from '@/services/api'
import { useFormularioValidado } from '@/composables/useFormularioValidado'
import BannerLlaveEfimera from '@/components/BannerLlaveEfimera.vue'
import BaseAlert from '@/components/BaseAlert.vue'
import BaseField from '@/components/BaseField.vue'
import BaseInput from '@/components/BaseInput.vue'
import BaseTextarea from '@/components/BaseTextarea.vue'
import BaseButton from '@/components/BaseButton.vue'
import BaseFileDrop from '@/components/BaseFileDrop.vue'

const { datos, errorVisible, esValido, marcarTocado, alEnviar } = useFormularioValidado(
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
const alerta = reactive({ mensaje: '', tipo: 'info' })

const credencialesListas = computed(() => Boolean(llavePrivada.value && certificado.value))

// El backend rechaza el envío cuando el certificado ya no es confiable; el
// mensaje del servidor es claro, pero acá se agrega el siguiente paso.
const MENSAJES = {
  CERTIFICADO_NO_VIGENTE:
    'Tu certificado ya no es válido porque el administrador regeneró su llave. Solicitá un certificado nuevo con tu folio y volvé a firmar la solicitud.',
  CERTIFICADO_NO_EMITIDO_POR_ADMIN:
    'Ese certificado no lo emitió el administrador de este sistema. Descargá el tuyo con tu folio y volvé a intentarlo.',
  CERTIFICADO_INVALIDO:
    'No se pudo leer el archivo del certificado. Subilo en formato PEM o CRT.',
  LLAVE_INVALIDA:
    'La llave privada no corresponde a ese certificado. Usá la llave que se descargó junto con el certificado.',
  SIN_CERT_ADMIN:
    'Todavía no existe un certificado de administrador. Avisá al administrador antes de firmar tu solicitud.',
}

function traducirError(error) {
  const codigo = error?.codigo
  if (codigo && MENSAJES[codigo]) return MENSAJES[codigo]
  return error?.message || 'Ocurrió un error al enviar la solicitud.'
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
  alerta.mensaje = ''
  const formData = new FormData()
  formData.append('datos', JSON.stringify(datosFormulario()))
  formData.append('llave_privada', llavePrivada.value)
  formData.append('certificado', certificado.value)

  cargando.value = true
  try {
    const respuesta = await api.crearSolicitud(formData)
    alerta.tipo = 'exito'
    alerta.mensaje = respuesta?.mensaje || 'Solicitud firmada y guardada.'
    limpiar()
  } catch (error) {
    alerta.tipo = 'error'
    alerta.mensaje = traducirError(error)
  } finally {
    cargando.value = false
  }
}

function limpiar() {
  datos.puesto = ''
  datos.empresa = ''
  datos.experiencia = ''
  datos.mensaje = ''
  llavePrivada.value = null
  certificado.value = null
}
</script>

<style scoped>
.bloque-titulo {
  font-size: 12px;
  font-weight: 700;
  letter-spacing: 0.1em;
  text-transform: uppercase;
  color: var(--color-tinta-suave);
  margin: var(--esp-6) 0 var(--esp-3);
}
</style>