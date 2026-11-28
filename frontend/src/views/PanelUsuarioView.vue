<template>
  <section class="view">
    <h1>Certificado de usuario</h1>
    <p class="texto-suave">
      Genera tu par de llaves y tu certificado firmado por el administrador.
    </p>

    <BaseAlert :mensaje="alerta.mensaje" :tipo="alerta.tipo" cerrable @cerrar="alerta.mensaje = ''" />

    <form class="form-certificado" @submit.prevent="generar">
      <div class="field">
        <label for="nombre">Nombre <span class="req">*</span></label>
        <input id="nombre" v-model.trim="form.nombre" type="text" autocomplete="name" required />
      </div>

      <div class="field">
        <label for="organizacion">Organización <span class="req">*</span></label>
        <input id="organizacion" v-model.trim="form.organizacion" type="text" required />
        <span class="hint">Área o unidad del titular (ej. Ing. en Sistemas).</span>
      </div>

      <div class="field">
        <label for="correo">Correo <span class="req">*</span></label>
        <input id="correo" v-model.trim="form.correo" type="email" autocomplete="email" required />
      </div>

      <button type="submit" class="btn btn-primario" :disabled="cargando">
        <BaseSpinner v-if="cargando" :activo="true" />
        {{ cargando ? 'Generando…' : 'Generar certificado' }}
      </button>
    </form>

    <ModalAdvertencia
      :abierto="modalAbierto"
      titulo="¿Regenerar tu certificado?"
      mensaje="Si generas un nuevo certificado, las firmas hechas con el par de llaves anterior dejarán de verificarse. Esta acción no se puede deshacer."
      texto-confirmar="Sí, generar"
      texto-cancelar="Cancelar"
      @confirmar="confirmarGeneracion"
      @cancelar="modalAbierto = false"
    />
  </section>
</template>

<script setup>
import { reactive, ref } from 'vue'
import { api } from '@/services/api'
import BaseAlert from '@/components/BaseAlert.vue'
import BaseSpinner from '@/components/BaseSpinner.vue'
import ModalAdvertencia from '@/components/ModalAdvertencia.vue'
import { descargarTresArchivos } from '@/utils/descargas'

const form = reactive({
  nombre: '',
  organizacion: '',
  correo: '',
})

const cargando = ref(false)
const modalAbierto = ref(false)
const alerta = reactive({ mensaje: '', tipo: 'info' })

// Traduce el `codigo` de la API a un mensaje entendible.
const MENSAJES = {
  SIN_CERT_ADMIN:
    'El administrador aún no ha generado su certificado. Pídele que lo cree antes de emitir el tuyo.',
  VALIDACION: 'Revisa los datos del formulario y vuelve a intentar.',
}

function traducirError(error) {
  const codigo = error?.codigo
  if (codigo && MENSAJES[codigo]) {
    return MENSAJES[codigo]
  }
  return error?.message || 'Ocurrió un error al generar el certificado.'
}

function mostrarError(mensaje, tipo = 'error') {
  alerta.tipo = tipo
  alerta.mensaje = mensaje
}

// El submit abre la advertencia; la generación real ocurre al confirmar.
function generar() {
  alerta.mensaje = ''
  modalAbierto.value = true
}

async function confirmarGeneracion() {
  modalAbierto.value = false
  cargando.value = true
  try {
    const respuesta = await api.generarCertificadoUsuario({
      nombre: form.nombre,
      organizacion: form.organizacion,
      correo: form.correo,
    })
    alerta.tipo = 'exito'
    alerta.mensaje = respuesta?.mensaje || 'Certificado generado.'
    // Descarga automática de los 3 archivos (base64 → .pem).
    descargarTresArchivos(respuesta?.archivos, 'usuario')
  } catch (error) {
    mostrarError(traducirError(error))
  } finally {
    cargando.value = false
  }
}
</script>