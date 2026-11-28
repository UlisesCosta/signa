<template>
  <div class="app">
    <header class="app-header">
      <span class="app-title">Signa</span>
      <nav class="app-nav">
        <router-link to="/admin">Administrador</router-link>
        <router-link to="/usuario">Usuario</router-link>
        <router-link to="/solicitud">Solicitud</router-link>
        <router-link to="/revision">Revisión</router-link>
      </nav>
    </header>

    <main class="app-main">
      <router-view />
    </main>

    <footer class="app-footer">
      Sistema de firma digital interno — proyecto final de Sistemas Operativos
    </footer>
  </div>
</template>

<script setup>
// Layout global y navegación. Las vistas viven en src/views/.
</script>
