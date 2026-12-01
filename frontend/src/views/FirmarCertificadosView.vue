<template>
  <section class="view">
    <h1>Certificados por firmar</h1>
    <p class="texto-suave">
      Firma las solicitudes de certificado pendientes con tu llave privada de administrador.
    </p>

    <FirmarSolicitudesCertificado />
  </section>
</template>

<script setup>
import FirmarSolicitudesCertificado from '@/components/FirmarSolicitudesCertificado.vue'
</script>

<style scoped>
.view {
  max-width: 960px;
  margin-inline: auto;
}
</style>