<template>
  <div v-if="visible" class="alert" :class="`alert-${tipo}`" role="alert">
    <div class="alert-contenido">
      <span class="alert-mensaje">{{ mensaje }}</span>
      <ul v-if="pasos.length" class="alert-pasos">
        <li v-for="(paso, indice) in pasos" :key="indice">{{ paso }}</li>
      </ul>
    </div>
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
  // Acciones concretas que se listan debajo del mensaje.
  pasos: { type: Array, default: () => [] },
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
  padding: 10px 14px;
  border-radius: 0 var(--radio) var(--radio) 0;
  border-left: 3px solid var(--color-tinta-suave);
  border-top: 1px solid var(--color-borde);
  border-right: 1px solid var(--color-borde);
  border-bottom: 1px solid var(--color-borde);
  background: var(--color-carta);
  margin-bottom: 1rem;
  font-size: 13.5px;
}

.alert-contenido {
  flex: 1;
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.alert-mensaje {
  line-height: 1.35;
}

.alert-pasos {
  margin: 0;
  padding-left: 1.1rem;
  font-size: 13px;
  line-height: 1.35;
}

.alert-info {
  border-left-color: var(--color-info);
  background: var(--color-info-tinte);
  color: var(--color-info);
}

.alert-exito {
  border-left-color: var(--color-exito);
  background: var(--color-exito-tinte);
  color: var(--color-exito);
}

.alert-error {
  border-left-color: var(--color-error);
  background: var(--color-error-tinte);
  color: var(--color-error);
}

.alert-aviso {
  border-left-color: var(--color-aviso);
  background: var(--color-aviso-tinte);
  color: var(--color-aviso);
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
