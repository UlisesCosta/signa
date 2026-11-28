<template>
  <section class="view">
    <h1>Solicitud de empleo</h1>
    <p class="texto-suave">
      Completa el formulario, adjunta tu llave privada y tu certificado, y firma la solicitud.
    </p>

    <BaseAlert :mensaje="alerta.mensaje" :tipo="alerta.tipo" cerrable @cerrar="alerta.mensaje = ''" />

    <form class="form-solicitud" @submit.prevent="enviar">
      <div class="field">
        <label for="puesto">Puesto <span class="req">*</span></label>
        <input id="puesto" v-model.trim="form.puesto" type="text" required />
      </div>

      <div class="field">
        <label for="empresa">Empresa <span class="req">*</span></label>
        <input id="empresa" v-model.trim="form.empresa" type="text" required />
      </div>

      <div class="field">
        <label for="experiencia">Experiencia <span class="req">*</span></label>
        <textarea id="experiencia" v-model.trim="form.experiencia" rows="3" required></textarea>
      </div>

      <div class="field">
        <label for="mensaje">Mensaje (opcional)</label>
        <textarea id="mensaje" v-model.trim="form.mensaje" rows="2"></textarea>
      </div>

      <div class="field">
        <label for="llavePrivada">Llave privada <span class="req">*</span></label>
        <input
          id="llavePrivada"
          ref="inputLlave"
          type="file"
          accept=".pem,.key"
          required
          @change="onLlave"
        />
        <span class="hint">Tu archivo de llave privada (.pem). Solo se usa para firmar y no se almacena.</span>
      </div>

      <div class="field">
        <label for="certificado">Certificado <span class="req">*</span></label>
        <input
          id="certificado"
          ref="inputCert"
          type="file"
          accept=".pem,.crt,.cer"
          required
          @change="onCertificado"
        />
        <span class="hint">Tu certificado (.pem) firmado por el administrador.</span>
      </div>

      <button type="submit" class="btn btn-primario" :disabled="cargando">
        <BaseSpinner v-if="cargando" :activo="true" />
        {{ cargando ? 'Firmando…' : 'Firmar y enviar' }}
      </button>
    </form>
  </section>
</template>

<script setup>
import { reactive, ref } from 'vue'
import { api } from '@/services/api'
import BaseAlert from '@/components/BaseAlert.vue'
import BaseSpinner from '@/components/BaseSpinner.vue'

const form = reactive({
  puesto: '',
  empresa: '',
  experiencia: '',
  mensaje: '',
})

// Archivos subidos (no se persisten; solo viajan en el FormData).
const llavePrivada = ref(null)
const certificado = ref(null)
const cargando = ref(false)
const inputLlave = ref(null)
const inputCert = ref(null)

const alerta = reactive({ mensaje: '', tipo: 'info' })

function onLlave(evento) {
  llavePrivada.value = evento.target.files?.[0] ?? null
}

function onCertificado(evento) {
  certificado.value = evento.target.files?.[0] ?? null
}

function datosFormulario() {
  return {
    puesto: form.puesto,
    empresa: form.empresa,
    experiencia: form.experiencia,
    ...(form.mensaje ? { mensaje: form.mensaje } : {}),
  }
}

async function enviar() {
  alerta.mensaje = ''
  const formData = new FormData()
  formData.append('datos', JSON.stringify(datosFormulario()))
  if (llavePrivada.value) {
    formData.append('llave_privada', llavePrivada.value)
  }
  if (certificado.value) {
    formData.append('certificado', certificado.value)
  }
  cargando.value = true
  try {
    const respuesta = await api.crearSolicitud(formData)
    alerta.tipo = 'exito'
    alerta.mensaje = respuesta?.mensaje || 'Solicitud firmada y guardada.'
    limpiarFormulario()
  } catch (error) {
    alerta.tipo = 'error'
    alerta.mensaje = error?.message || 'Ocurrió un error al enviar la solicitud.'
  } finally {
    cargando.value = false
  }
}

function limpiarFormulario() {
  form.puesto = ''
  form.empresa = ''
  form.experiencia = ''
  form.mensaje = ''
  llavePrivada.value = null
  certificado.value = null
  if (inputLlave.value) inputLlave.value.value = ''
  if (inputCert.value) inputCert.value.value = ''
}
</script>