<template>
  <nav class="pasos" aria-label="Progreso del flujo">
    <ol class="pasos-lista">
      <li
        v-for="(paso, indice) in pasos"
        :key="paso"
        class="paso"
        :class="{
          'paso-activo': indice === actual,
          'paso-hecho': indice < actual,
        }"
        :aria-current="indice === actual ? 'step' : undefined"
      >
        <span class="paso-num">{{ indice + 1 }}</span>
        <span class="paso-nombre">{{ paso }}</span>
      </li>
    </ol>
  </nav>
</template>

<script setup>
defineProps({
  pasos: { type: Array, default: () => ['Certificado', 'Solicitud', 'Revisión'] },
  actual: { type: Number, default: 0 }, // índice del paso actual
})
</script>

<style scoped>
.pasos {
  margin-bottom: var(--esp-5);
}

.pasos-lista {
  display: flex;
  gap: var(--esp-2);
  list-style: none;
  margin: 0;
  padding: 0;
  flex-wrap: wrap;
}

.paso {
  display: flex;
  align-items: center;
  gap: var(--esp-2);
  padding: var(--esp-2) var(--esp-3);
  border: 1px solid var(--color-borde);
  border-radius: var(--radio);
  color: var(--color-tinta-suave);
  font-size: 14px;
  font-weight: 600;
  background: var(--color-carta);
}

.paso-num {
  display: inline-grid;
  place-items: center;
  width: 22px;
  height: 22px;
  border-radius: 50%;
  background: var(--color-papel);
  color: var(--color-tinta-suave);
  font-size: 13px;
}

.paso-activo {
  border-color: var(--color-sello);
  color: var(--color-sello);
  box-shadow: 0 0 0 3px var(--color-sello-tinte);
}

.paso-activo .paso-num {
  background: var(--color-sello);
  color: #ffffff;
}

.paso-hecho .paso-num {
  background: var(--color-exito-tinte);
  color: var(--color-exito);
}
</style>