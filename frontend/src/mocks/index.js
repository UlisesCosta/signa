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

/** Estado simulado del admin: cambia al generar el certificado (solo en memoria). */
let adminMock = { existe: false }

/** Solicitudes de certificado pendientes de firma (panel de admin, T5.1.6). */
let solicitudesCertificadoMock = [
  {
    id: 1,
    nombre: 'María López',
    organizacion: 'Ing. en Sistemas',
    correo: 'maria@tec.mx',
    estado: 'pendiente',
    fecha: '2026-11-28T09:30:00-06:00',
  },
  {
    id: 2,
    nombre: 'Juan Pérez',
    organizacion: 'Ing. Electrónica',
    correo: 'juan@tec.mx',
    estado: 'pendiente',
    fecha: '2026-11-28T10:15:00-06:00',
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
    return simularLatencia({ ok: true, ...adminMock })
  },

  async generarCertificadoAdmin(datos) {
    adminMock = {
      existe: true,
      administrador: { ...datos },
      huella: 'a'.repeat(128),
      fecha: new Date().toISOString(),
    }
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

  async listarSolicitudesCertificado() {
    return simularLatencia({ ok: true, solicitudes: [...solicitudesCertificadoMock] })
  },

  async firmarSolicitudCertificado(id, formData) {
    solicitudesCertificadoMock = solicitudesCertificadoMock.filter((s) => s.id !== id)
    return simularLatencia({
      ok: true,
      mensaje: 'Certificado firmado correctamente (mock).',
      certificado_id: id,
      folio: `FOLIO-${id}`,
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