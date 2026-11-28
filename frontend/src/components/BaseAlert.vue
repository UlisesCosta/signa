<template>
  <div v-if="visible" class="alert" :class="`alert-${tipo}`" role="alert">
    <span class="alert-mensaje">{{ mensaje }}</span>
    <button
      v-if="cerrable"
      class="alert-cerrar"
      type="button"
      aria-label="Cerrar"
      @click="ocultar"
    >
      ×
    </button>
  </div>
</template>

<script setup>
import { ref, watch } from 'vue'

const props = defineProps({
  // Mensaje a mostrar. Si cambia a vacío, la alerta se oculta.
  mensaje: { type: String, default: '' },
  // info | exito | error | aviso
  tipo: { type: String, default: 'info' },
  cerrable: { type: Boolean, default: false },
})

const emit = defineEmits(['cerrar'])

const visible = ref(Boolean(props.mensaje))

watch(
  () => props.mensaje,
  (nuevo) => {
    visible.value = Boolean(nuevo)
  },
)

function ocultar() {
  visible.value = false
  emit('cerrar')
}
</script>

<style scoped>
.alert {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.75rem;
  padding: 0.7rem 1rem;
  border-radius: var(--radio);
  border: 1px solid transparent;
  margin-bottom: 1rem;
}

.alert-mensaje {
  flex: 1;
}

.alert-info {
  background: #ddf4ff;
  border-color: #54aeff;
  color: #0969da;
}

.alert-exito {
  background: #dafbe1;
  border-color: #4ac26b;
  color: #1a7f37;
}

.alert-error {
  background: #ffebe9;
  border-color: #ff8182;
  color: #cf222e;
}

.alert-aviso {
  background: #fff8c5;
  border-color: #d4a72c;
  color: #7d4e00;
}

.alert-cerrar {
  background: none;
  border: none;
  font-size: 1.25rem;
  line-height: 1;
  cursor: pointer;
  color: inherit;
  padding: 0 0.2rem;
}
</style>
