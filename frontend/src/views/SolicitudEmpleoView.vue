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

      <button type="submit" class="btn btn-primario">Firmar y enviar</button>
    </form>
  </section>
</template>

<script setup>
import { reactive } from 'vue'
import { api } from '@/services/api'
import BaseAlert from '@/components/BaseAlert.vue'

const form = reactive({
  puesto: '',
  empresa: '',
  experiencia: '',
  mensaje: '',
})

const alerta = reactive({ mensaje: '', tipo: 'info' })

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
  try {
    const respuesta = await api.crearSolicitud(formData)
    alerta.tipo = 'exito'
    alerta.mensaje = respuesta?.mensaje || 'Solicitud firmada y guardada.'
  } catch (error) {
    alerta.tipo = 'error'
    alerta.mensaje = error?.message || 'Ocurrió un error al enviar la solicitud.'
  }
}
</script>