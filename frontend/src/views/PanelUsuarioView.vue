<template>
  <section class="view" :class="{ 'view--panel': Boolean(folio) }">
    <div class="view-contenido">
    <h1>Certificado de usuario</h1>
    <p class="texto-suave">
      Solicita tu certificado: recibes un folio y descargas tu llave privada. Con ese
      folio descargas después el certificado firmado por el administrador.
    </p>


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
    </div>

    <div class="panel-col">
      <PanelEntregables :visible="Boolean(folio)" titulo="Tu folio">
        <div class="panel-item">
          <code class="panel-dato">{{ folio }}</code>
          <BaseButton variante="secundario" texto="Copiar folio" @click="copiarFolio" />
        </div>
        <p class="panel-nota">
          Guarda este folio: lo necesitarás, junto con tu nombre y correo, para descargar el
          certificado firmado por el administrador.
        </p>
      </PanelEntregables>

      <PanelEntregables :visible="Boolean(folio)" titulo="Tus llaves">
        <div class="panel-item">
          <code class="panel-dato">usuario_llave_privada.pem</code>
          <BaseButton variante="secundario" texto="Descargar" @click="descargarLlavePrivada" />
        </div>
        <div class="panel-item">
          <code class="panel-dato">usuario_llave_publica.pem</code>
          <BaseButton variante="secundario" texto="Descargar" @click="descargarLlavePublica" />
        </div>
        <p class="panel-nota">
          Descarga y guarda tus dos llaves: no podrás volver a descargarlas.
        </p>
      </PanelEntregables>
    </div>

    <ModalAdvertencia
      :abierto="modalAbierto"
      titulo="¿Enviar tu solicitud?"
      mensaje="Se generará tu folio y se descargarán tus llaves. Descárgalas ahora: no podrás volver a descargarlas."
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
import PanelEntregables from '@/components/PanelEntregables.vue'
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
      { validar: (v) => /^(?!\.)(?!.*\.\.)([A-Za-z0-9_'+\-.]+[A-Za-z0-9_+\-]?)@([A-Za-z0-9](?:[A-Za-z0-9-]*[A-Za-z0-9])?\.)+[A-Za-z]{2,}$/.test(v), mensaje: 'Usa el formato nombre@dominio.com' },
      { validar: (v) => v.length <= 255, mensaje: 'El correo no puede tener más de 255 caracteres' },
    ],
  },
)

const cargando = ref(false)
const modalAbierto = ref(false)
const folio = ref('')
const llavePrivada = ref('')
const llavePublica = ref('')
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
    llavePrivada.value = respuesta?.archivos?.llave_privada || ''
    llavePublica.value = respuesta?.archivos?.llave_publica || ''
    if (llavePrivada.value) {
      descargarBase64(llavePrivada.value, 'usuario_llave_privada.pem', 'application/x-pem-file')
    }
    if (llavePublica.value) {
      descargarBase64(llavePublica.value, 'usuario_llave_publica.pem', 'application/x-pem-file')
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

function descargarLlavePrivada() {
  descargarBase64(llavePrivada.value, 'usuario_llave_privada.pem', 'application/x-pem-file')
}

function descargarLlavePublica() {
  descargarBase64(llavePublica.value, 'usuario_llave_publica.pem', 'application/x-pem-file')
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

.form-certificado {
  display: grid;
  gap: var(--esp-4);
  max-width: 720px;
}

.panel-col {
  display: flex;
  flex-direction: column;
  gap: var(--esp-4);
}

/* Sin panel visible el contenedor no debe ocupar una fila del grid. */
.view:not(.view--panel) .panel-col {
  display: none;
}
</style>