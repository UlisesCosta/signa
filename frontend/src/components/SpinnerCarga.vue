<script setup>
defineProps({
  texto: { type: String, default: 'Cargando…' },
  tamano: { type: Number, default: 28 },
  enLinea: { type: Boolean, default: false }
})
</script>

<template>
  <div class="spinner" :class="{ 'spinner--linea': enLinea }" role="status" aria-live="polite">
    <span class="spinner__circulo" :style="{ width: `${tamano}px`, height: `${tamano}px` }" />
    <span v-if="texto" class="spinner__texto">{{ texto }}</span>
  </div>
</template>

<style scoped>
.spinner { display: flex; flex-direction: column; align-items: center; gap: .5rem; padding: 1rem; }
.spinner--linea { flex-direction: row; padding: 0; }
.spinner__circulo {
  border: 3px solid #cbd5e1; border-top-color: #2563eb; border-radius: 50%;
  animation: girar .8s linear infinite;
}
.spinner__texto { font-size: .9rem; color: #475569; }
@keyframes girar { to { transform: rotate(360deg); } }
</style>
