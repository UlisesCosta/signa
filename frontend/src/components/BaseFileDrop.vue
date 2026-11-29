<template>
  <div class="filedrop">
    <label
      class="filedrop-zona"
      :class="{ 'filedrop-activa': activo, 'filedrop-error': error, 'filedrop-con-archivo': archivo }"
      @dragover.prevent="sobre = true"
      @dragleave.prevent="sobre = false"
      @drop.prevent="alSoltar"
    >
      <input
        ref="input"
        type="file"
        :accept="accept"
        class="filedrop-input"
        @change="alSeleccionar"
      />

      <template v-if="archivo">
        <svg class="filedrop-icono" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
          <path d="M7 3h7l5 5v13H7z" />
          <path d="M14 3v5h5" />
        </svg>
        <span class="filedrop-nombre">{{ archivo.name }}</span>
        <span class="filedrop-tamano">{{ tamanoLegible }}</span>
        <button
          type="button"
          class="filedrop-quitar"
          aria-label="Quitar archivo"
          @click.prevent.stop="quitar"
        >
          ×
        </button>
      </template>

      <template v-else>
        <svg class="filedrop-icono" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
          <path d="M12 16V4M8 8l4-4 4 4" />
          <path d="M4 16v3h16v-3" />
        </svg>
        <span class="filedrop-titulo">{{ titulo }}</span>
        <span class="filedrop-ayuda">{{ ayuda || hintArchivo }}</span>
      </template>
    </label>

    <span v-if="error" class="filedrop-error-texto" role="alert">{{ error }}</span>
  </div>
</template>

<script setup>
import { computed, ref } from 'vue'

const props = defineProps({
  modelValue: { type: Object, default: null }, // File | null
  accept: { type: String, default: '.pem,.key,.crt,.cer' },
  titulo: { type: String, default: 'Arrastra tu archivo o haz clic para elegirlo' },
  ayuda: { type: String, default: '' },
  maxSize: { type: Number, default: 1024 * 1024 }, // 1 MB
})

const emit = defineEmits(['update:modelValue'])

const input = ref(null)
const sobre = ref(false)
const error = ref('')
const archivo = computed(() => props.modelValue)
const activo = computed(() => sobre.value)

const tamanoLegible = computed(() => {
  const bytes = archivo.value?.size ?? 0
  if (bytes < 1024) return `${bytes} B`
  return `${(bytes / 1024).toFixed(1)} KB`
})

const hintArchivo = computed(
  () => `Formatos: ${props.accept.replace(/\./g, '').replace(/,/g, ', ')} · máx. 1 MB`,
)

function extensionesAceptadas() {
  return props.accept
    .split(',')
    .map((e) => e.trim().toLowerCase())
    .filter(Boolean)
}

function validar(archivo) {
  if (!archivo) return 'Selecciona un archivo.'
  if (archivo.size === 0) return 'El archivo está vacío.'
  if (archivo.size > props.maxSize) return 'El archivo supera 1 MB.'

  const extension = `.${archivo.name.split('.').pop().toLowerCase()}`
  if (!extensionesAceptadas().includes(extension)) {
    return `Este no parece un archivo válido (${extension}).`
  }
  return ''
}

function asignar(archivo) {
  const mensaje = validar(archivo)
  if (mensaje) {
    error.value = mensaje
    emit('update:modelValue', null)
    return
  }
  error.value = ''
  emit('update:modelValue', archivo)
}

function alSeleccionar(evento) {
  asignar(evento.target.files?.[0] ?? null)
}

function alSoltar(evento) {
  sobre.value = false
  asignar(evento.dataTransfer?.files?.[0] ?? null)
}

function quitar() {
  error.value = ''
  emit('update:modelValue', null)
  if (input.value) input.value.value = ''
}
</script>

<style scoped>
.filedrop {
  display: flex;
  flex-direction: column;
  gap: var(--esp-1);
}

.filedrop-zona {
  position: relative;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: var(--esp-1);
  padding: var(--esp-5);
  border: 1.5px dashed var(--color-borde-fuerte);
  border-radius: var(--radio-lg);
  background: var(--color-papel);
  cursor: pointer;
  text-align: center;
  transition: border-color 0.12s ease, background 0.12s ease, box-shadow 0.12s ease;
}

.filedrop-zona:hover,
.filedrop-activa {
  border-color: var(--color-sello);
  background: var(--color-sello-tinte);
}

.filedrop-con-archivo {
  border-style: solid;
  border-color: var(--color-exito);
  background: var(--color-exito-tinte);
}

.filedrop-error {
  border-color: var(--color-error);
  background: var(--color-error-tinte);
}

.filedrop-input {
  position: absolute;
  width: 1px;
  height: 1px;
  opacity: 0;
  pointer-events: none;
}

.filedrop-icono {
  width: 28px;
  height: 28px;
  fill: none;
  stroke: var(--color-sello);
  stroke-width: 1.6;
  stroke-linecap: round;
  stroke-linejoin: round;
}

.filedrop-con-archivo .filedrop-icono {
  stroke: var(--color-exito);
}

.filedrop-titulo {
  font-size: 14px;
  font-weight: 600;
  color: var(--color-tinta);
}

.filedrop-nombre {
  font-size: 14px;
  font-weight: 600;
  color: var(--color-tinta);
  word-break: break-all;
}

.filedrop-tamano {
  font-size: 12.5px;
  color: var(--color-tinta-suave);
  font-family: var(--fuente-datos);
}

.filedrop-ayuda {
  font-size: 12.5px;
  color: var(--color-tinta-suave);
}

.filedrop-quitar {
  position: absolute;
  top: var(--esp-2);
  right: var(--esp-2);
  border: none;
  background: var(--color-carta);
  color: var(--color-tinta-suave);
  width: 26px;
  height: 26px;
  border-radius: 50%;
  font-size: 18px;
  line-height: 1;
  cursor: pointer;
  box-shadow: var(--sombra-1);
}

.filedrop-quitar:hover {
  color: var(--color-error);
}

.filedrop-error-texto {
  font-size: 13px;
  color: var(--color-error);
}
</style>