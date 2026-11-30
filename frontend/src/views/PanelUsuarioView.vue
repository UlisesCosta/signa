<template>
  <section class="view">
    <h1>Certificado de usuario</h1>
    <p class="texto-suave">
      Solicita tu certificado: recibes un folio y descargas tu llave privada. Con ese
      folio descargas después el certificado firmado por el administrador.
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
        texto="Solicitar certificado"
      />
    </form>

    <section v-if="folio" class="folio">
      <h2 class="bloque-titulo">Tu folio</h2>
      <p class="texto-suave">
        Guárdalo: lo necesitas para descargar el certificado firmado.
      </p>
      <div class="folio-linea">
        <code class="folio-codigo">{{ folio }}</code>
        <BaseButton variante="secundario" texto="Copiar folio" @click="copiarFolio" />
      </div>
      <p class="texto-suave">
        Tus llaves privada y pública se descargaron automáticamente y solo se muestran una vez.
      </p>
    </section>

    <ModalAdvertencia
      :abierto="modalAbierto"
      titulo="¿Enviar tu solicitud?"
      mensaje="Se generará tu folio y se descargará tu llave privada. La llave solo se muestra una vez, así que guárdala antes de continuar."
      texto-confirmar="Sí, solicitar"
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
import { descargarBase64 } from '@/utils/descargas'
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
      { validar: (v) => v.length <= 64, mensaje: 'El nombre no puede tener más de 64 caracteres' },
    ],
    organizacion: [
      { validar: (v) => v.trim().length > 0, mensaje: 'La organización es obligatoria' },
      { validar: (v) => v.length <= 64, mensaje: 'La organización no puede tener más de 64 caracteres' },
    ],
    correo: [
      { validar: (v) => v.length > 0, mensaje: 'El correo es obligatorio' },
      { validar: (v) => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v), mensaje: 'Usa el formato nombre@dominio.com' },
    ],
  },
)

const cargando = ref(false)
const modalAbierto = ref(false)
const folio = ref('')
const alerta = reactive({ mensaje: '', tipo: 'info' })

const MENSAJES = {
  ERROR_CRIPTO:
    'No se pudieron generar tus llaves. Intenta de nuevo; si el problema continúa, avisa al equipo.',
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
    const respuesta = await api.solicitarCertificado({
      nombre: datos.nombre,
      organizacion: datos.organizacion,
      correo: datos.correo,
    })
    folio.value = respuesta?.folio || ''
    alerta.tipo = 'exito'
    alerta.mensaje = respuesta?.mensaje || 'Solicitud registrada.'
    if (respuesta?.archivos?.llave_privada) {
      descargarBase64(respuesta.archivos.llave_privada, 'usuario_llave_privada.pem', 'application/x-pem-file')
    }
    if (respuesta?.archivos?.llave_publica) {
      descargarBase64(respuesta.archivos.llave_publica, 'usuario_llave_publica.pem', 'application/x-pem-file')
    }
  } catch (error) {
    alerta.tipo = 'error'
    alerta.mensaje = traducirError(error)
  } finally {
    cargando.value = false
  }
}

async function copiarFolio() {
  try {
    await navigator.clipboard.writeText(folio.value)
    alerta.tipo = 'exito'
    alerta.mensaje = 'Folio copiado al portapapeles.'
  } catch {
    alerta.tipo = 'error'
    alerta.mensaje = 'No se pudo copiar el folio. Selecciónalo y cópialo a mano.'
  }
}
</script>

<style scoped>
.view {
  max-width: 640px;
  margin-inline: auto;
}

.form-certificado {
  display: grid;
  gap: var(--esp-4);
  max-width: 720px;
}

.folio {
  max-width: 720px;
  margin-top: var(--esp-6);
  padding: var(--esp-4);
  background: var(--color-papel);
  border: 1px solid var(--color-borde);
  border-radius: var(--radio);
}

.bloque-titulo {
  font-size: 12px;
  font-weight: 700;
  letter-spacing: 0.1em;
  text-transform: uppercase;
  color: var(--color-tinta-suave);
  margin: 0 0 var(--esp-2);
}

.folio-linea {
  display: flex;
  align-items: center;
  gap: var(--esp-3);
  flex-wrap: wrap;
  margin: var(--esp-3) 0;
}

.folio-codigo {
  font-family: var(--fuente-datos);
  font-size: 18px;
  font-weight: 700;
  color: var(--color-tinta);
}
</style>