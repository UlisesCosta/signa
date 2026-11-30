<template>
  <transition name="panel">
    <aside
      v-if="visible"
      class="panel"
      aria-live="polite"
      :aria-label="titulo"
    >
      <header class="panel-cab">
        <span class="panel-titulo">{{ titulo }}</span>
        <span class="panel-marca" aria-hidden="true">✓</span>
      </header>
      <div class="panel-cuerpo">
        <slot />
      </div>
    </aside>
  </transition>
</template>

<script setup>
defineProps({
  visible: { type: Boolean, default: false },
  titulo: { type: String, default: 'Entregables' },
})
</script>

<style scoped>
.panel {
  position: sticky;
  top: var(--esp-4);
  display: flex;
  flex-direction: column;
  gap: var(--esp-3);
  padding: var(--esp-4);
  background: var(--color-carta);
  border: 1px solid var(--color-borde);
  border-radius: var(--radio-lg);
  box-shadow: var(--sombra-1);
}

.panel-cab {
  display: flex;
  align-items: center;
  gap: var(--esp-2);
  padding-bottom: var(--esp-3);
  border-bottom: 1px solid var(--color-borde);
}

.panel-titulo {
  flex: 1;
  font-size: 12px;
  font-weight: 700;
  letter-spacing: 0.1em;
  text-transform: uppercase;
  color: var(--color-tinta-suave);
}

.panel-marca {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 20px;
  height: 20px;
  border-radius: 50%;
  background: var(--color-exito);
  color: #fff;
  font-size: 12px;
  font-weight: 700;
}

.panel-cuerpo {
  display: flex;
  flex-direction: column;
  gap: var(--esp-2);
}

/* Contenido insertado por la vista (slot) */
:slotted(.panel-item) {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: var(--esp-3);
  padding: var(--esp-2) var(--esp-3);
  background: var(--color-papel);
  border: 1px solid var(--color-borde);
  border-radius: var(--radio-sm);
}

:slotted(.panel-dato) {
  font-family: var(--fuente-datos);
  font-size: 13px;
  font-weight: 700;
  color: var(--color-tinta);
  word-break: break-all;
}

:slotted(.panel-nota) {
  margin: 0;
  font-size: 13px;
  color: var(--color-tinta-suave);
}

/* Transición de entrada */
.panel-enter-active,
.panel-leave-active {
  transition: opacity 0.2s ease, transform 0.2s ease;
}

.panel-enter-from,
.panel-leave-to {
  opacity: 0;
  transform: translateX(12px);
}
</style>