<template>
  <section class="view">
    <h1>Estado del certificado</h1>
    <p class="texto-suave">
      Consulta con tu folio y descarga el certificado firmado por el administrador.
    </p>

    <BannerLlaveEfimera />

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

    <section v-if="certificado" ref="listoRef" class="listo">
      <h2 class="bloque-titulo">Certificado listo</h2>
      <p class="texto-suave">Descarga el certificado firmado por el administrador.</p>
      <BaseButton variante="secundario" texto="Descargar certificado" @click="descargar" />
    </section>
  </section>
</template>

<script setup>
import { nextTick, reactive, ref } from 'vue'
import { api } from '@/services/api'
import { useFormularioValidado } from '@/composables/useFormularioValidado'
import { descargarBase64 } from '@/utils/descargas'
import BannerLlaveEfimera from '@/components/BannerLlaveEfimera.vue'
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
      { validar: (v) => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v), mensaje: 'Usa el formato nombre@dominio.com' },
    ],
  },
)

const cargando = ref(false)
const certificado = ref('')
const alerta = reactive({ mensaje: '', tipo: 'info' })
const alertaRef = ref(null)
const listoRef = ref(null)

async function mostrarResultado() {
  await nextTick()
  const destino = certificado.value ? listoRef.value : alertaRef.value
  destino?.scrollIntoView({ behavior: 'smooth', block: 'center' })
}

const MENSAJES = {
  SOLICITUD_PENDIENTE:
    'Tu certificado sigue pendiente de firma. Vuelve más tarde con el mismo folio.',
  FOLIO_INVALIDO: 'El folio no es válido. Revisa el folio y los datos del titular.',
  FOLIO_CADUCADO: 'El folio ya fue usado. Solicita uno nuevo para descargar el certificado.',
  CERTIFICADO_NO_DISPONIBLE:
    'Tu solicitud está firmada, pero no se encontró el certificado. Avisa al administrador.',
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
  } catch (error) {
    alerta.tipo = 'error'
    alerta.mensaje = traducirError(error)
  } finally {
    cargando.value = false
    await mostrarResultado()
  }
}

function descargar() {
  descargarBase64(certificado.value, 'usuario_certificado.pem', 'application/x-pem-file')
}
</script>

<style scoped>
.view {
  max-width: 640px;
  margin-inline: auto;
}

.form-consulta {
  display: grid;
  gap: var(--esp-4);
  max-width: 720px;
}

.alerta-ancla {
  scroll-margin-top: var(--esp-6);
}

.listo {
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
</style>