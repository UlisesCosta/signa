<template>
  <div class="zona">
    <header class="app-header">
      <router-link class="app-title" to="/usuario">Signa</router-link>
      <nav class="app-nav">
        <router-link to="/usuario/certificado">Solicitar certificado</router-link>
        <router-link to="/usuario/solicitud">Solicitud de empleo</router-link>
        <router-link to="/usuario/estado">Estado del certificado</router-link>
      </nav>

      <router-link class="salir" to="/" aria-label="Salir al menú principal" title="Salir">
        <svg viewBox="0 0 24 24" aria-hidden="true">
          <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" fill="none" stroke="currentColor" stroke-width="1.8" />
          <polyline points="16 17 21 12 16 7" fill="none" stroke="currentColor" stroke-width="1.8" />
          <line x1="21" y1="12" x2="9" y2="12" stroke="currentColor" stroke-width="1.8" />
        </svg>
      </router-link>
    </header>

    <main class="app-main">
      <router-view />
    </main>
  </div>
</template>

<script setup>
</script>

<style scoped>
.app-title {
  text-decoration: none;
}

.salir {
  margin-left: auto;
  display: grid;
  place-items: center;
  width: 36px;
  height: 36px;
  border-radius: var(--radio-sm);
  color: var(--color-error);
}

.salir:hover {
  background: var(--color-error-tinte);
}

.salir svg {
  width: 20px;
  height: 20px;
}
</style>