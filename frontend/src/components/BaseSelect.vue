<template>
  <select
    :name="name"
    :value="modelValue"
    :aria-invalid="invalido ? 'true' : undefined"
    class="base-select"
    @change="$emit('update:modelValue', $event.target.value)"
    @blur="$emit('blur')"
  >
    <option v-for="opcion in opciones" :key="opcion.value" :value="opcion.value">
      {{ opcion.label }}
    </option>
  </select>
</template>

<script setup>
defineProps({
  modelValue: { type: String, default: '' },
  name: { type: String, default: '' },
  opciones: { type: Array, default: () => [] }, // [{ value, label }]
  invalido: { type: Boolean, default: false },
})

defineEmits(['update:modelValue', 'blur'])
</script>

<style scoped>
.base-select {
  width: 100%;
  padding: 10px 12px;
  border: 1px solid var(--color-borde-fuerte);
  border-radius: var(--radio-sm);
  font: inherit;
  font-size: 16px;
  color: var(--color-tinta);
  background: var(--color-carta);
  transition: border-color 0.12s ease, box-shadow 0.12s ease;
}

.base-select:focus {
  border-color: var(--color-sello);
  outline: none;
  box-shadow: 0 0 0 3px var(--color-sello-tinte);
}

.base-select[aria-invalid='true'] {
  border-color: var(--color-error);
  box-shadow: 0 0 0 3px var(--color-error-tinte);
}
</style>