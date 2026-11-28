<template>
  <div class="base-field">
    <label :for="campoId">{{ label }} <span v-if="requerido" class="req">*</span></label>

    <slot :id="campoId" :error-id="errorId" :help-id="helpId" :invalido="!!error" />

    <span v-if="ayuda" :id="helpId" class="hint">{{ ayuda }}</span>
    <span v-if="error" :id="errorId" class="err" role="alert">{{ error }}</span>
  </div>
</template>

<script setup>
import { computed } from 'vue'

const props = defineProps({
  label: { type: String, required: true },
  error: { type: String, default: '' },
  ayuda: { type: String, default: '' },
  id: { type: String, default: '' },
  requerido: { type: Boolean, default: false },
})

// id estable para el control y su mensaje de error.
const base = props.id || props.label.toLowerCase().replace(/\s+/g, '-')
const campoId = computed(() => `${base}-input`)
const errorId = computed(() => `${base}-error`)
const helpId = computed(() => `${base}-ayuda`)
</script>

<style scoped>
.base-field {
  display: flex;
  flex-direction: column;
  gap: var(--esp-1);
  margin-bottom: var(--esp-4);
}

.base-field label {
  font-weight: 600;
  font-size: 14px;
  color: var(--color-tinta);
}

.req {
  color: var(--color-error);
}

.hint {
  font-size: 13px;
  color: var(--color-tinta-suave);
}

.err {
  font-size: 13px;
  color: var(--color-error);
}
</style>