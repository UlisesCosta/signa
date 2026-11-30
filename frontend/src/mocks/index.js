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

/** Solicitudes de certificado pendientes de firma (panel admin, T5.1.6). */
let solicitudesCertificadoMock = [
  {
    id: 1,
    nombre: 'María López',
    organizacion: 'Ing. en Sistemas',
    correo: 'maria@empresa.com',
    estado: 'pendiente',
    fecha: '2026-11-27T09:30:00',
  },
  {
    id: 2,
    nombre: 'Juan Pérez',
    organizacion: 'Diseño UX',
    correo: 'juan@empresa.com',
    estado: 'pendiente',
    fecha: '2026-11-27T10:15:00',
  },
]

/** Retorna datos simulados tras una pequeña latencia. */
function simularLatencia(datos, ms = 400) {
  return new Promise((resolver) => {
    setTimeout(() => resolver(datos), ms)
  })
}

let adminCertGenerado = false

export const apiMock = {
  async adminEstado() {
    return simularLatencia({ ok: true, existe: adminCertGenerado })
  },

  async generarCertificadoAdmin(datos) {
    adminCertGenerado = true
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

  async solicitarCertificado(datos) {
    // El backend genera 16 bytes aleatorios (32 hex); el mock imita ese formato.
    const folio = Array.from(crypto.getRandomValues(new Uint8Array(16)))
      .map((b) => b.toString(16).padStart(2, '0'))
      .join('')
    return simularLatencia({
      ok: true,
      folio,
      archivos: {
        llave_privada: 'LS0tLS1CRUdJTiBQUklWQVRFIEtFWS0tLS0t',
        llave_publica: 'LS0tLS1CRUdJTiBQVUJMSUMgS0VZLS0tLS0=',
      },
      mensaje: 'Solicitud registrada. Guarda tu folio y descarga tus llaves.',
    })
  },

  async descargarCertificado({ folio }) {
    if (folio.startsWith('PENDIENTE')) {
      return simularLatencia({
        ok: false,
        codigo: 'SOLICITUD_PENDIENTE',
        mensaje: 'Tu certificado aún está pendiente de firma por el administrador.',
      })
    }

    if (folio.startsWith('USADO')) {
      return simularLatencia({
        ok: false,
        codigo: 'FOLIO_CADUCADO',
        mensaje: 'El folio ya fue usado. Solicita uno nuevo para descargar el certificado.',
      })
    }

    return simularLatencia({
      ok: true,
      archivos: {
        certificado: 'LS0tLS1CRUdJTiBDRVJUSUZJQ0FURS0tLS0t',
      },
      mensaje: 'Certificado firmado por el administrador.',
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

  async listarSolicitudesCertificado() {
    return simularLatencia({ ok: true, solicitudes: [...solicitudesCertificadoMock] })
  },

  async firmarSolicitudCertificado(id) {
    const solicitud = solicitudesCertificadoMock.find((s) => s.id === id)
    solicitudesCertificadoMock = solicitudesCertificadoMock.filter((s) => s.id !== id)
    return simularLatencia({
      ok: true,
      folio: `SIG-${id}`,
      certificado_id: id,
      mensaje: 'Certificado firmado correctamente (mock).',
      nombre: solicitud?.nombre,
    })
  },
}
