<template>
  <input
    :name="name"
    :type="type"
    :value="modelValue"
    :placeholder="placeholder"
    :autocomplete="autocomplete"
    :aria-invalid="invalido ? 'true' : undefined"
    class="base-input"
    @input="$emit('update:modelValue', $event.target.value)"
    @blur="$emit('blur')"
  />
</template>

<script setup>
defineProps({
  modelValue: { type: String, default: '' },
  name: { type: String, default: '' },
  type: { type: String, default: 'text' },
  placeholder: { type: String, default: '' },
  autocomplete: { type: String, default: 'off' },
  invalido: { type: Boolean, default: false },
})

defineEmits(['update:modelValue', 'blur'])
</script>

<style scoped>
.base-input {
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

.base-input:focus {
  border-color: var(--color-sello);
  outline: none;
  box-shadow: 0 0 0 3px var(--color-sello-tinte);
}

.base-input[aria-invalid='true'] {
  border-color: var(--color-error);
  box-shadow: 0 0 0 3px var(--color-error-tinte);
}
</style>