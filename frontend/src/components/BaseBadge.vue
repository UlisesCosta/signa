<template>
  <span class="base-badge" :class="`badge-${tipo}`">
    <svg class="badge-icono" viewBox="0 0 16 16" aria-hidden="true" focusable="false">
      <path v-if="tipo === 'exito'" d="M3 8.5l3.2 3.2L13 5" />
      <path v-else-if="tipo === 'error'" d="M4 4l8 8M12 4l-8 8" />
      <path v-else d="M8 3v6M8 12h.01" />
    </svg>
    <slot>{{ texto }}</slot>
  </span>
</template>

<script setup>
defineProps({
  tipo: { type: String, default: 'info' }, // exito | error | info | aviso | laton
  texto: { type: String, default: '' },
})
</script>

<style scoped>
.base-badge {
  display: inline-flex;
  align-items: center;
  gap: var(--esp-1);
  padding: 3px 10px;
  border-radius: var(--radio-sm);
  font-size: 13px;
  font-weight: 600;
  border: 1px solid transparent;
}

.badge-icono {
  width: 14px;
  height: 14px;
  fill: none;
  stroke: currentColor;
  stroke-width: 1.8;
  stroke-linecap: round;
  stroke-linejoin: round;
}

.badge-exito {
  background: var(--color-exito-tinte);
  color: var(--color-exito);
}

.badge-error {
  background: var(--color-error-tinte);
  color: var(--color-error);
}

.badge-aviso {
  background: var(--color-aviso-tinte);
  color: var(--color-aviso);
}

.badge-info {
  background: var(--color-info-tinte);
  color: var(--color-info);
}

.badge-laton {
  background: var(--color-laton-tinte);
  color: var(--color-laton);
}
</style>