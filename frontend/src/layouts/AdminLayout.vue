<template>
  <div class="zona">
    <header class="app-header">
      <router-link class="app-title" to="/admin">Signa</router-link>
      <nav class="app-nav">
        <router-link to="/admin/certificado">Crear certificado</router-link>
        <span class="nav-pendiente">Certificados por firmar</span>
        <router-link to="/admin/solicitudes">Solicitudes de empleo</router-link>

        <router-link class="salir" to="/" aria-label="Salir al menú principal" title="Salir">
          <svg viewBox="0 0 24 24" aria-hidden="true">
            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" fill="none" stroke="currentColor" stroke-width="1.8" />
            <polyline points="16 17 21 12 16 7" fill="none" stroke="currentColor" stroke-width="1.8" />
            <line x1="21" y1="12" x2="9" y2="12" stroke="currentColor" stroke-width="1.8" />
          </svg>
        </router-link>
      </nav>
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

.nav-pendiente {
  padding: var(--esp-2) var(--esp-3);
  color: var(--color-tinta-suave);
  font-size: 14px;
}

.zona {
  flex: 1;
  display: flex;
  flex-direction: column;
}

.salir {
  display: grid;
  place-items: center;
  width: 32px;
  height: 32px;
  padding: 0;
  border: 0;
  margin-left: var(--esp-2);
  border-radius: var(--radio-sm);
  background: var(--color-error-tinte);
  color: var(--color-error);
  transition: background .15s ease;
}

.salir:hover {
  background: color-mix(in srgb, var(--color-error-tinte), var(--color-error) 14%);
}

.salir:focus-visible {
  outline: 2px solid var(--color-error);
  outline-offset: 2px;
}

.salir svg {
  width: 18px;
  height: 18px;
}
</style>