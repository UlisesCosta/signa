<template>
  <div class="hub-pagina">
    <header class="app-header">
      <router-link class="app-title" to="/">Signa</router-link>
    </header>

    <main class="hub-main">
      <section class="hub">
        <div class="hub-bienvenida">
          <h2>¿Qué quieres hacer hoy?</h2>
          <p>Elige tu zona: administrador o usuario.</p>
        </div>

        <div class="hub-tarjetas">
          <router-link class="zona zona-admin" to="/admin">
            <div class="zona-cabecera">
              <span class="zona-icono-marco" aria-hidden="true">
                <svg class="zona-icono" viewBox="0 0 24 24" aria-hidden="true">
                  <path
                    d="M12 2l7 3v6c0 4.4-3 8.3-7 9.9C8 19.3 5 15.4 5 11V5l7-3z"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.8"
                    stroke-linejoin="round"
                  />
                  <path d="M9.5 12l1.8 1.8 3.4-3.6" fill="none" stroke="currentColor" stroke-width="1.8" />
                </svg>
              </span>
              <div class="zona-textos">
                <h1>Administrador</h1>
                <p>Emite certificados y revisa solicitudes firmadas.</p>
              </div>
              <span v-if="estadoAdmin" class="zona-estado" :data-estado="estadoAdminTipo">
                <span class="sr-only">Estado: </span>{{ estadoAdmin }}
              </span>
            </div>

            <ul class="zona-tareas">
              <li>
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                Crear certificado
              </li>
              <li>
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="M14 3v5h5M9 14l2 2 4-4" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                Certificados por firmar
              </li>
              <li>
                <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="7" width="18" height="13" rx="2" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M3 12h18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                Solicitudes de empleo
              </li>
            </ul>

            <span class="zona-cta">
              Entrar
              <svg class="zona-cta-flecha" viewBox="0 0 24 24" aria-hidden="true">
                <path d="M5 12h14m-6-6 6 6-6 6" fill="none" stroke="currentColor"
                      stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
              </svg>
            </span>
          </router-link>

          <router-link class="zona zona-usuario" to="/usuario">
            <div class="zona-cabecera">
              <span class="zona-icono-marco" aria-hidden="true">
                <svg class="zona-icono" viewBox="0 0 24 24" aria-hidden="true">
                  <circle cx="12" cy="8" r="3.4" fill="none" stroke="currentColor" stroke-width="1.8" />
                  <path
                    d="M5 20c0-3.6 3.1-6 7-6s7 2.4 7 6"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.8"
                    stroke-linecap="round"
                  />
                </svg>
              </span>
              <div class="zona-textos">
                <h1>Usuario</h1>
                <p>Obtén tu certificado y firma tu solicitud de empleo.</p>
              </div>
            </div>

            <ul class="zona-tareas">
              <li>
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="8" cy="12" r="4" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="M12 12h9M17 12v3M20 12v2" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                Solicitar certificado
              </li>
              <li>
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="M14 3v5h5M9 13h6M9 17h4" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                Solicitud de empleo
              </li>
              <li>
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2l7 3v6c0 4.4-3 8.3-7 9.9C8 19.3 5 15.4 5 11V5l7-3z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="M9.5 12l1.8 1.8 3.4-3.6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                Estado del certificado
              </li>
            </ul>

            <span class="zona-cta">
              Entrar
              <svg class="zona-cta-flecha" viewBox="0 0 24 24" aria-hidden="true">
                <path d="M5 12h14m-6-6 6 6-6 6" fill="none" stroke="currentColor"
                      stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
              </svg>
            </span>
          </router-link>
        </div>
      </section>
    </main>
  </div>
</template>

<script setup>
import { onMounted, ref } from 'vue'
import { api } from '@/services/api'

const estadoAdmin = ref('')
const estadoAdminTipo = ref('vacio')

onMounted(async () => {
  try {
    const respuesta = await api.adminEstado()
    if (respuesta?.existe) {
      estadoAdmin.value = 'Certificado activo'
      estadoAdminTipo.value = 'ok'
    } else {
      estadoAdmin.value = 'Sin certificado'
      estadoAdminTipo.value = 'vacio'
    }
  } catch {
    estadoAdmin.value = ''
  }
})
</script>

<style scoped>
.hub-pagina {
  flex: 1;
  display: flex;
  flex-direction: column;
}

.app-title {
  text-decoration: none;
}

.hub-main {
  flex: 1;
  display: grid;
  place-items: center;
  padding: var(--esp-6) var(--esp-4);
}

.hub {
  width: 100%;
  max-width: 960px;
}

.hub-tarjetas {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: var(--esp-5);
}

.zona {
  display: flex;
  flex-direction: column;
  background: var(--color-carta);
  border: 1px solid var(--color-borde);
  border-top: 3px solid var(--color-sello);
  border-radius: var(--radio-lg);
  box-shadow: var(--sombra-1);
  padding: var(--esp-5);
  color: var(--color-tinta);
  text-decoration: none;
  transition: box-shadow .18s ease, transform .18s ease, border-color .18s ease;
}

.zona:hover {
  transform: translateY(-2px);
  box-shadow: var(--sombra-2);
  border-color: var(--color-sello);
}

.zona:active {
  transform: translateY(0);
  box-shadow: var(--sombra-1);
}

.zona:focus-visible {
  outline: 2px solid var(--color-sello);
  outline-offset: 2px;
}

.zona-usuario {
  border-top-color: var(--color-laton);
}

.zona-usuario:hover {
  border-color: var(--color-laton);
}

.zona-cabecera {
  display: flex;
  align-items: flex-start;
  gap: var(--esp-3);
}

.zona-icono-marco {
  width: 48px;
  height: 48px;
  flex: none;
  display: grid;
  place-items: center;
  border-radius: var(--radio);
  background: var(--color-sello-tinte);
  color: var(--color-sello);
}

.zona-usuario .zona-icono-marco {
  background: var(--color-laton-tinte);
  color: var(--color-laton);
}

.zona-icono {
  width: 26px;
  height: 26px;
}

.zona-textos {
  flex: 1;
}

.zona h1 {
  margin: 0;
  font-size: 24px;
  font-weight: 700;
  letter-spacing: -0.01em;
}

.zona p {
  margin: var(--esp-1) 0 0;
  color: var(--color-tinta-suave);
  font-size: 14px;
}

.zona-estado {
  margin-left: auto;
  display: inline-flex;
  align-items: center;
  gap: var(--esp-1);
  padding: 2px var(--esp-2);
  border-radius: 999px;
  background: var(--color-papel);
  color: var(--color-tinta-suave);
  font-size: 12px;
  font-weight: 600;
  white-space: nowrap;
}

.zona-estado[data-estado="ok"] {
  background: var(--color-exito-tinte);
  color: var(--color-exito);
}

.zona-estado[data-estado="vacio"] {
  background: var(--color-aviso-tinte);
  color: var(--color-aviso);
}

.zona-cta {
  margin-top: var(--esp-4);
  align-self: stretch;
  justify-content: center;
  display: inline-flex;
  align-items: center;
  gap: var(--esp-1);
  padding: var(--esp-2) var(--esp-3);
  border-radius: 999px;
  background: var(--color-sello-tinte);
  color: var(--color-sello);
  font-size: 14px;
  font-weight: 600;
  transition: background .15s ease, gap .15s ease;
}

.zona-usuario .zona-cta {
  background: var(--color-laton-tinte);
  color: var(--color-laton);
}

.zona-cta-flecha {
  width: 16px;
  height: 16px;
}

.zona:hover .zona-cta {
  gap: var(--esp-2);
}

.sr-only {
  position: absolute;
  width: 1px;
  height: 1px;
  padding: 0;
  margin: -1px;
  overflow: hidden;
  clip: rect(0, 0, 0, 0);
  white-space: nowrap;
  border: 0;
}

.zona-tareas {
  list-style: none;
  margin: var(--esp-5) 0 0;
  padding: var(--esp-3) 0 0;
  border-top: 1px solid var(--color-borde);
  display: grid;
  gap: var(--esp-2);
  color: var(--color-tinta);
  font-weight: 600;
}

.zona-tareas li {
  display: flex;
  align-items: center;
  gap: var(--esp-2);
}

.zona-tareas svg {
  width: 16px;
  height: 16px;
  flex: none;
  color: var(--color-tinta-suave);
}

.hub-bienvenida {
  margin: 0 0 var(--esp-5);
  text-align: center;
}

.hub-bienvenida h2 {
  margin: 0;
  font-size: 22px;
  font-weight: 700;
  letter-spacing: -0.01em;
}

.hub-bienvenida p {
  margin: var(--esp-1) 0 0;
  color: var(--color-tinta-suave);
  font-size: 14px;
}

@media (max-width: 720px) {
  .hub-tarjetas {
    grid-template-columns: 1fr;
  }
}

@media (prefers-reduced-motion: reduce) {
  .zona,
  .zona-cta {
    transition: none;
  }
  .zona:hover {
    transform: none;
  }
  .zona:hover .zona-cta {
    gap: var(--esp-1);
  }
}
</style>