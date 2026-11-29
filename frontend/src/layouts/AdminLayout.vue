<template>
  <div class="zona">
    <header class="app-header">
      <router-link class="app-title" to="/admin">Signa</router-link>
      <nav class="app-nav">
        <router-link to="/admin/certificado">Crear certificado</router-link>
        <span class="nav-pendiente">Certificados por firmar</span>
        <router-link to="/admin/solicitudes">Solicitudes de empleo</router-link>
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
</style>