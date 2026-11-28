<script setup>
import { computed } from 'vue'

const props = defineProps({
  tipo: { type: String, default: 'info', validator: (v) => ['exito', 'error', 'advertencia', 'info'].includes(v) },
  titulo: { type: String, default: '' },
  mensaje: { type: String, default: '' },
  codigo: { type: String, default: '' },
  cerrable: { type: Boolean, default: true }
})
const emit = defineEmits(['cerrar'])

const iconos = { exito: '✔', error: '✖', advertencia: '⚠', info: 'ℹ' }
const rol = computed(() => (props.tipo === 'error' ? 'alert' : 'status'))
</script>

<template>
  <div class="alerta" :class="`alerta--${tipo}`" :role="rol">
    <span class="alerta__icono" aria-hidden="true">{{ iconos[tipo] }}</span>
    <div class="alerta__cuerpo">
      <strong v-if="titulo" class="alerta__titulo">{{ titulo }}</strong>
      <p v-if="mensaje" class="alerta__mensaje">{{ mensaje }}</p>
      <slot />
      <small v-if="codigo" class="alerta__codigo">Código: {{ codigo }}</small>
    </div>
    <button v-if="cerrable" type="button" class="alerta__cerrar" aria-label="Cerrar alerta" @click="emit('cerrar')">×</button>
  </div>
</template>

<style scoped>
.alerta { display: flex; gap: .75rem; padding: .9rem 1rem; border-radius: 8px; border: 1px solid; margin-bottom: 1rem; }
.alerta--exito { background: #f0fdf4; border-color: #86efac; color: #14532d; }
.alerta--error { background: #fef2f2; border-color: #fca5a5; color: #7f1d1d; }
.alerta--advertencia { background: #fffbeb; border-color: #fcd34d; color: #78350f; }
.alerta--info { background: #eff6ff; border-color: #93c5fd; color: #1e3a8a; }
.alerta__icono { font-weight: bold; }
.alerta__cuerpo { flex: 1; }
.alerta__titulo { display: block; margin-bottom: .2rem; }
.alerta__mensaje { margin: 0; }
.alerta__codigo { display: block; margin-top: .4rem; opacity: .75; font-family: monospace; }
.alerta__cerrar { background: none; border: none; font-size: 1.3rem; cursor: pointer; color: inherit; line-height: 1; }
</style>
