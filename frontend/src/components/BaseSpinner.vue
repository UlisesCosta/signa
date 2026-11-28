<template>
  <span v-if="activo" class="spinner" role="status" aria-label="Cargando">
    <span class="spinner-anillo"></span>
    <span v-if="etiqueta" class="spinner-etiqueta">{{ etiqueta }}</span>
  </span>
</template>

<script setup>
defineProps({
  activo: { type: Boolean, default: true },
  etiqueta: { type: String, default: '' },
})
</script>

<style scoped>
.spinner {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
}

.spinner-anillo {
  width: 1.25rem;
  height: 1.25rem;
  border: 3px solid var(--color-borde);
  border-top-color: var(--color-primario);
  border-radius: 50%;
  animation: girar 0.7s linear infinite;
}

.spinner-etiqueta {
  color: var(--color-texto-suave);
  font-size: 0.9rem;
}

@keyframes girar {
  to {
    transform: rotate(360deg);
  }
}
</style>
