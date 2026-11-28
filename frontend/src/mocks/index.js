/**
 * Mocks de la API.
 *
 * Permiten desarrollar las vistas sin backend. Se activan con
 * VITE_USE_MOCKS=true (ver src/services/api.js).
 *
 * Cada método devuelve el mismo contrato que el endpoint real:
 *   éxito:  { ok: true, ... }
 *   error:  { ok: false, codigo: '...', mensaje: '...' }
 */

/** Datos de ejemplo para el listado de solicitudes (revisión). */
export const solicitudesMock = [
  {
    id: 1,
    usuario: 'María López',
    datos: { puesto: 'Desarrolladora backend', empresa: 'ACME' },
    fecha: '2026-11-27T09:30:00',
    firma_valida: true,
    cadena_valida: true,
  },
  {
    id: 2,
    usuario: 'Juan Pérez',
    datos: { puesto: 'Diseñador UX', empresa: 'Globant' },
    fecha: '2026-11-27T10:15:00',
    firma_valida: true,
    cadena_valida: false,
  },
  {
    id: 3,
    usuario: 'Ana Torres',
    datos: { puesto: 'Analista QA', empresa: 'MercadoLibre' },
    fecha: '2026-11-27T11:00:00',
    firma_valida: false,
    cadena_valida: false,
  },
]

/** Retorna datos simulados tras una pequeña latencia. */
function simularLatencia(datos, ms = 400) {
  return new Promise((resolver) => {
    setTimeout(() => resolver(datos), ms)
  })
}

export const apiMock = {
  async adminEstado() {
    return simularLatencia({ ok: true, existe: false })
  },

  async generarCertificadoAdmin(datos) {
    return simularLatencia({
      ok: true,
      archivos: {
        llave_privada: 'LS0tLS1CRUdJTiBQUklWQVRFIEtFWS0tLS0t',
        llave_publica: 'LS0tLS1CRUdJTiBQVUJMSUMgS0VZLS0tLS0=',
        certificado: 'LS0tLS1CRUdJTiBDRVJUSUZJQ0FURS0tLS0t',
      },
      mensaje: 'Certificado de administrador generado (mock).',
    })
  },

  async generarCertificadoUsuario(datos) {
    return simularLatencia({
      ok: true,
      archivos: {
        llave_privada: 'LS0tLS1CRUdJTiBQUklWQVRFIEtFWS0tLS0t',
        llave_publica: 'LS0tLS1CRUdJTiBQVUJMSUMgS0VZLS0tLS0=',
        certificado: 'LS0tLS1CRUdJTiBDRVJUSUZJQ0FURS0tLS0t',
      },
      mensaje: 'Certificado de usuario generado (mock).',
    })
  },

  async crearSolicitud(formData) {
    return simularLatencia({
      ok: true,
      solicitud: {
        id: 99,
        fecha: new Date().toISOString(),
      },
      mensaje: 'Solicitud firmada y guardada (mock).',
    })
  },

  async listarSolicitudes() {
    return simularLatencia({ ok: true, solicitudes: solicitudesMock })
  },
}
