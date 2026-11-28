<template>
  <textarea
    :name="name"
    :value="modelValue"
    :rows="rows"
    :placeholder="placeholder"
    :aria-invalid="invalido ? 'true' : undefined"
    class="base-textarea"
    @input="$emit('update:modelValue', $event.target.value)"
    @blur="$emit('blur')"
  ></textarea>
</template>

<script setup>
defineProps({
  modelValue: { type: String, default: '' },
  name: { type: String, default: '' },
  rows: { type: Number, default: 3 },
  placeholder: { type: String, default: '' },
  invalido: { type: Boolean, default: false },
})

defineEmits(['update:modelValue', 'blur'])
</script>

<style scoped>
.base-textarea {
  width: 100%;
  padding: 10px 12px;
  border: 1px solid var(--color-borde-fuerte);
  border-radius: var(--radio-sm);
  font: inherit;
  font-size: 16px;
  color: var(--color-tinta);
  background: var(--color-carta);
  resize: vertical;
  transition: border-color 0.12s ease, box-shadow 0.12s ease;
}

.base-textarea:focus {
  border-color: var(--color-sello);
  outline: none;
  box-shadow: 0 0 0 3px var(--color-sello-tinte);
}

.base-textarea[aria-invalid='true'] {
  border-color: var(--color-error);
  box-shadow: 0 0 0 3px var(--color-error-tinte);
}
</style>