<template>
  <section class="view">
    <h1>Revisión de solicitudes</h1>
    <p>Verifica, por separado, la firma y la cadena de confianza de cada solicitud.</p>

    <BaseAlert
      :mensaje="alerta.mensaje"
      :tipo="alerta.tipo"
      cerrable
      @cerrar="alerta.mensaje = ''"
    />

    <div class="revision-acciones">
      <BaseButton
        variante="secundario"
        texto="Actualizar"
        :cargando="cargando"
        @click="cargarSolicitudes"
      />
    </div>

    <div v-if="cargando && solicitudes.length === 0" class="revision-cargando">
      <BaseSpinner activo etiqueta="Cargando solicitudes…" />
    </div>

    <div v-else-if="solicitudes.length === 0" class="revision-vacia">
      No hay solicitudes registradas.
    </div>

    <div v-else class="revision-tabla">
      <table>
        <caption>Solicitudes registradas y resultado de sus verificaciones</caption>
        <thead>
          <tr>
            <th scope="col">Solicitud</th>
            <th scope="col">Usuario</th>
            <th scope="col">Datos</th>
            <th scope="col">Firma</th>
            <th scope="col">Certificado del administrador</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="solicitud in solicitudes" :key="solicitud.id">
            <td>
              <strong>#{{ solicitud.id }}</strong>
              <span class="revision-fecha">{{ formatoFecha(solicitud.fecha) }}</span>
            </td>
            <td>{{ solicitud.usuario || 'No registrado' }}</td>
            <td>
              <span v-if="solicitud.datos?.puesto">{{ solicitud.datos.puesto }}</span>
              <span v-if="solicitud.datos?.empresa" class="revision-dato-secundario">
                {{ solicitud.datos.empresa }}
              </span>
              <span v-if="!solicitud.datos?.puesto && !solicitud.datos?.empresa">Sin datos</span>
            </td>
            <td>
              <div
                class="revision-verificacion"
                :class="solicitud.firma_valida ? 'estado-valido' : 'estado-invalido'"
              >
                <span class="revision-estado-titulo">
                  {{ solicitud.firma_valida ? 'Firma válida' : 'Firma inválida' }}
                </span>
                <span class="revision-descripcion">
                  {{
                    solicitud.firma_valida
                      ? 'Datos y certificado coincidentes.'
                      : 'Los datos no coinciden con la firma.'
                  }}
                </span>
              </div>
            </td>
            <td>
              <div
                class="revision-verificacion"
                :class="solicitud.cadena_valida ? 'estado-valido' : 'estado-invalido'"
              >
                <span class="revision-estado-titulo">
                  {{ solicitud.cadena_valida ? 'Emitido por el administrador' : 'No emitido por el administrador' }}
                </span>
                <span class="revision-descripcion">
                  {{
                    solicitud.cadena_valida
                      ? 'Certificado dentro de la cadena vigente.'
                      : 'Certificado distinto o no vigente.'
                  }}
                </span>
              </div>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </section>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue'
import { api } from '@/services/api'
import BaseAlert from '@/components/BaseAlert.vue'
import BaseButton from '@/components/BaseButton.vue'
import BaseSpinner from '@/components/BaseSpinner.vue'

const solicitudes = ref([])
const cargando = ref(false)
const alerta = reactive({ mensaje: '', tipo: 'info' })

onMounted(cargarSolicitudes)

async function cargarSolicitudes() {
  cargando.value = true
  alerta.mensaje = ''

  try {
    const respuesta = await api.listarSolicitudes()
    solicitudes.value = Array.isArray(respuesta?.solicitudes) ? respuesta.solicitudes : []
  } catch (error) {
    alerta.tipo = 'error'
    alerta.mensaje = error?.message || 'No fue posible cargar las solicitudes.'
  } finally {
    cargando.value = false
  }
}

function formatoFecha(fecha) {
  if (!fecha) return 'Fecha no disponible'

  const valor = new Date(fecha)
  if (Number.isNaN(valor.getTime())) return fecha

  return new Intl.DateTimeFormat('es-MX', {
    dateStyle: 'medium',
    timeStyle: 'short',
  }).format(valor)
}
</script>

<style scoped>
.revision-acciones {
  display: flex;
  justify-content: flex-end;
  margin: var(--esp-4) 0;
}

.revision-cargando,
.revision-vacia {
  display: flex;
  min-height: 140px;
  align-items: center;
  justify-content: center;
  color: var(--color-tinta-suave);
  border: 1px dashed var(--color-borde-fuerte);
  border-radius: var(--radio);
}

.revision-tabla {
  overflow-x: auto;
}

table {
  width: 100%;
  border-collapse: collapse;
  font-size: 14px;
}

caption {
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

th,
td {
  padding: var(--esp-3);
  text-align: left;
  vertical-align: top;
  border-bottom: 1px solid var(--color-borde);
}

th {
  color: var(--color-tinta-suave);
  background: var(--color-papel);
  font-size: 12px;
  letter-spacing: 0.04em;
  text-transform: uppercase;
}

.revision-fecha,
.revision-dato-secundario,
.revision-descripcion {
  display: block;
  color: var(--color-tinta-suave);
  font-size: 13px;
  margin-top: var(--esp-1);
}

.revision-verificacion {
  min-width: 170px;
  padding: var(--esp-2) var(--esp-3);
  border: 1px solid var(--color-borde);
  border-left-width: 3px;
  border-radius: var(--radio-sm);
  background: var(--color-carta);
}

.estado-valido {
  border-left-color: var(--color-exito);
  background: var(--color-exito-tinte);
}

.estado-invalido {
  border-left-color: var(--color-error);
  background: var(--color-error-tinte);
}

.revision-estado-titulo {
  display: block;
  color: var(--color-tinta);
  font-size: 13px;
  font-weight: 700;
  line-height: 1.25;
}

.estado-valido .revision-estado-titulo {
  color: var(--color-exito);
}

.estado-invalido .revision-estado-titulo {
  color: var(--color-error);
}

@media (max-width: 700px) {
  .view {
    padding: var(--esp-4);
  }

  th,
  td {
    padding: var(--esp-2);
  }
}
</style>
