<template>
  <button
    :type="type"
    :class="['btn', `btn-${variante}`, { 'btn-bloqueado': bloqueado }]"
    :disabled="disabled || cargando"
    :aria-busy="cargando || undefined"
    @click="$emit('click', $event)"
  >
    <span v-if="cargando" class="btn-spinner" aria-hidden="true"></span>
    <slot>{{ texto }}</slot>
  </button>
</template>

<script setup>
defineProps({
  variante: { type: String, default: 'primario' }, // primario | secundario | peligro | texto
  type: { type: String, default: 'button' },
  texto: { type: String, default: '' },
  disabled: { type: Boolean, default: false },
  cargando: { type: Boolean, default: false },
  bloqueado: { type: Boolean, default: false },
})

defineEmits(['click'])
</script>

<style scoped>
.btn-bloqueado {
  width: 100%;
}

.btn-spinner {
  width: 14px;
  height: 14px;
  border: 2px solid currentColor;
  border-top-color: transparent;
  border-radius: 50%;
  animation: girar 0.7s linear infinite;
}

@keyframes girar {
  to {
    transform: rotate(360deg);
  }
}
</style>