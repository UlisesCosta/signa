<script setup>
import { ref, watch, onBeforeUnmount } from 'vue'

const props = defineProps({
  visible: { type: Boolean, default: false },
  titulo: { type: String, default: 'Advertencia' },
  textoConfirmar: { type: String, default: 'Confirmar' },
  textoCancelar: { type: String, default: 'Cancelar' },
  textoConfirmacion: { type: String, default: '' }, // si se define, exige marcar casilla
  procesando: { type: Boolean, default: false }
})
const emit = defineEmits(['confirmar', 'cancelar'])

const aceptado = ref(false)

function cancelar() {
  if (!props.procesando) emit('cancelar')
}
function alPresionarTecla(e) {
  if (e.key === 'Escape') cancelar()
}

watch(() => props.visible, (v) => {
  aceptado.value = false
  if (v) document.addEventListener('keydown', alPresionarTecla)
  else document.removeEventListener('keydown', alPresionarTecla)
})
onBeforeUnmount(() => document.removeEventListener('keydown', alPresionarTecla))
</script>

<template>
  <Teleport to="body">
    <div v-if="visible" class="modal__fondo" @click.self="cancelar">
      <div class="modal" role="alertdialog" aria-modal="true" aria-labelledby="modal-titulo">
        <h2 id="modal-titulo" class="modal__titulo">⚠ {{ titulo }}</h2>
        <div class="modal__contenido"><slot /></div>

        <label v-if="textoConfirmacion" class="modal__confirmacion">
          <input v-model="aceptado" type="checkbox" :disabled="procesando" />
          {{ textoConfirmacion }}
        </label>

        <div class="modal__acciones">
          <button type="button" class="btn btn--secundario" :disabled="procesando" @click="cancelar">
            {{ textoCancelar }}
          </button>
          <button
            type="button"
            class="btn btn--peligro"
            :disabled="procesando || (!!textoConfirmacion && !aceptado)"
            @click="emit('confirmar')"
          >
            {{ procesando ? 'Procesando…' : textoConfirmar }}
          </button>
        </div>
      </div>
    </div>
  </Teleport>
</template>

<style scoped>
.modal__fondo { position: fixed; inset: 0; background: rgba(15, 23, 42, .55); display: grid; place-items: center; padding: 1rem; z-index: 1000; }
.modal { background: #fff; border-radius: 10px; max-width: 560px; width: 100%; padding: 1.5rem; box-shadow: 0 20px 40px rgba(0,0,0,.25); }
.modal__titulo { margin: 0 0 1rem; color: #b45309; font-size: 1.25rem; }
.modal__contenido { color: #334155; font-size: .95rem; }
.modal__confirmacion { display: flex; gap: .5rem; align-items: flex-start; margin: 1rem 0; font-weight: 600; color: #7f1d1d; }
.modal__acciones { display: flex; justify-content: flex-end; gap: .75rem; margin-top: 1rem; }
.btn { padding: .55rem 1.1rem; border-radius: 6px; border: none; cursor: pointer; font-weight: 600; }
.btn:disabled { opacity: .55; cursor: not-allowed; }
.btn--secundario { background: #e2e8f0; color: #0f172a; }
.btn--peligro { background: #dc2626; color: #fff; }
</style>
