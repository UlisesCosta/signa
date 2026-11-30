<template>
  <div class="banner-llave" role="note">
    <svg class="banner-icono" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
      <path d="M12 3l7 3v5c0 4.5-3 8-7 10-4-2-7-5.5-7-10V6l7-3z" />
      <path d="M9 12l2 2 4-4" />
    </svg>
    <p class="banner-texto">
      <slot>
        Descarga y guarda tu llave privada: no podrás volver a descargarla.
      </slot>
    </p>
  </div>
</template>

<script setup>
// Banda informativa reutilizable sobre la llave privada (regla de seguridad clave).
</script>

<style scoped>
.banner-llave {
  display: flex;
  gap: var(--esp-3);
  align-items: flex-start;
  padding: var(--esp-3) var(--esp-4);
  background: var(--color-info-tinte);
  border-left: 3px solid var(--color-info);
  border-radius: 0 var(--radio) var(--radio) 0;
  margin-bottom: var(--esp-4);
}

.banner-icono {
  width: 20px;
  height: 20px;
  flex-shrink: 0;
  fill: none;
  stroke: var(--color-info);
  stroke-width: 1.8;
  stroke-linecap: round;
  stroke-linejoin: round;
  margin-top: 2px;
}

.banner-texto {
  margin: 0;
  font-size: 13.5px;
  color: var(--color-info);
}
</style>