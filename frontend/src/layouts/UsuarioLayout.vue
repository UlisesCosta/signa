<template>
  <div class="zona">
    <header class="app-header">
      <router-link class="app-title" to="/usuario">Signa</router-link>
      <nav class="app-nav">
        <router-link to="/usuario/certificado">Solicitar certificado</router-link>
        <router-link to="/usuario/solicitud">Solicitud de empleo</router-link>
        <router-link to="/usuario/estado">Estado del certificado</router-link>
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
</style>