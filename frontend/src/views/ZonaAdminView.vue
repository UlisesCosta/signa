<template>
  <section class="view">
    <h1>Panel del administrador</h1>
    <p class="texto-suave">Emite certificados y revisa las solicitudes firmadas.</p>

    <nav class="app-nav">
      <router-link to="/admin/certificado">Crear certificado</router-link>
      <span class="tarea-pendiente">Certificados por firmar</span>
      <router-link to="/admin/solicitudes">Solicitudes de empleo</router-link>
    </nav>
  </section>
</template>

<script setup>
</script>

<style scoped>
.tarea-pendiente {
  padding: var(--esp-2) var(--esp-3);
  color: var(--color-tinta-suave);
  font-size: 14px;
}
</style>