<template>
  <section class="view">
    <Pasos :actual="0" />

    <h1>Certificado de usuario</h1>
    <p class="texto-suave">
      Genera tu par de llaves y tu certificado firmado por el administrador.
    </p>

    <BannerLlaveEfimera />

    <BaseAlert :mensaje="alerta.mensaje" :tipo="alerta.tipo" cerrable @cerrar="alerta.mensaje = ''" />

    <form class="form-certificado" novalidate @submit.prevent="alEnviar(abrirAdvertencia)">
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

      <BaseField
        label="Organización"
        requerido
        ayuda="Área o unidad del titular (ej. Ing. en Sistemas)."
        :error="errorVisible.organizacion"
      >
        <template #default="{ id, errorId, helpId, invalido }">
          <BaseInput
            v-model="datos.organizacion"
            :id="id"
            name="organizacion"
            type="text"
            placeholder="Ing. en Sistemas"
            :invalido="invalido"
            :aria-describedby="errorVisible.organizacion ? errorId : helpId"
            @blur="marcarTocado('organizacion')"
          />
        </template>
      </BaseField>

      <BaseField
        label="Correo electrónico"
        requerido
        ayuda="Se incluirá en tu certificado."
        :error="errorVisible.correo"
      >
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
        texto="Generar certificado"
      />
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
import { useFormularioValidado } from '@/composables/useFormularioValidado'
import { descargarTresArchivos } from '@/utils/descargas'
import Pasos from '@/components/Pasos.vue'
import BannerLlaveEfimera from '@/components/BannerLlaveEfimera.vue'
import BaseAlert from '@/components/BaseAlert.vue'
import BaseField from '@/components/BaseField.vue'
import BaseInput from '@/components/BaseInput.vue'
import BaseButton from '@/components/BaseButton.vue'
import ModalAdvertencia from '@/components/ModalAdvertencia.vue'

const { datos, errorVisible, esValido, marcarTocado, alEnviar } = useFormularioValidado(
  { nombre: '', organizacion: '', correo: '' },
  {
    nombre: [
      { validar: (v) => v.trim().length >= 3, mensaje: 'El nombre debe tener al menos 3 caracteres' },
      {
        validar: (v) => /^[A-Za-zÁÉÍÓÚÑáéíóúñ .'-]+$/.test(v),
        mensaje: 'El nombre solo puede contener letras y espacios',
      },
    ],
    organizacion: [
      { validar: (v) => v.trim().length > 0, mensaje: 'La organización es obligatoria' },
    ],
    correo: [
      { validar: (v) => v.length > 0, mensaje: 'El correo es obligatorio' },
      { validar: (v) => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v), mensaje: 'Usa el formato nombre@dominio.com' },
    ],
  },
)

const cargando = ref(false)
const modalAbierto = ref(false)
const alerta = reactive({ mensaje: '', tipo: 'info' })

const MENSAJES = {
  SIN_CERT_ADMIN:
    'El administrador aún no ha generado su certificado. Pídele que lo cree antes de emitir el tuyo.',
  VALIDACION: 'Revisa los datos del formulario y vuelve a intentar.',
}

function traducirError(error) {
  const codigo = error?.codigo
  if (codigo && MENSAJES[codigo]) return MENSAJES[codigo]
  return error?.message || 'Ocurrió un error al generar el certificado.'
}

function abrirAdvertencia() {
  alerta.mensaje = ''
  modalAbierto.value = true
}

async function confirmarGeneracion() {
  modalAbierto.value = false
  cargando.value = true
  try {
    const respuesta = await api.generarCertificadoUsuario({
      nombre: datos.nombre,
      organizacion: datos.organizacion,
      correo: datos.correo,
    })
    alerta.tipo = 'exito'
    alerta.mensaje = respuesta?.mensaje || 'Certificado generado.'
    descargarTresArchivos(respuesta?.archivos, 'usuario')
  } catch (error) {
    alerta.tipo = 'error'
    alerta.mensaje = traducirError(error)
  } finally {
    cargando.value = false
  }
}
</script>