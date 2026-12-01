/**
 * Cliente de la API de Signa.
 *
 * Reglas (README):
 * - `fetch` nativo (sin Axios).
 * - Se revisa `response.ok`: fetch NO lanza error en 4xx/5xx.
 * - Los errores llegan con el formato unificado { ok:false, codigo, mensaje }.
 * - Si no hay conexión, el error sale con `codigo: 'ERROR_RED'`.
 * - Para FormData NO se fija `Content-Type` a mano.
 *
 * Para trabajar sin backend, crea un archivo `.env` con VITE_USE_MOCKS=true
 * (o exporta esa variable); entonces `api` usa los mocks de src/mocks/.
 */

import { apiMock } from '@/mocks'

const USAR_MOCKS = import.meta.env.VITE_USE_MOCKS === 'true'
const BASE_URL = import.meta.env.VITE_API_URL || '/api'

/**
 * Realiza la petición y normaliza la respuesta.
 *
 * @param {string} ruta Ruta relativa a la API (sin '/api').
 * @param {object} [opciones] Opciones de fetch.
 * @returns {Promise<any>} Cuerpo JSON de la respuesta (en éxito).
 */
async function request(ruta, opciones = {}) {
  let respuesta
  try {
    respuesta = await fetch(`${BASE_URL}${ruta}`, opciones)
  } catch (causa) {
    // fetch solo rechaza cuando no hay conexión con el servidor.
    const error = new Error('No hay conexión con el servidor. Revisá que la API esté en ejecución.')
    error.codigo = 'ERROR_RED'
    error.causa = causa
    throw error
  }

  let datos = null
  try {
    datos = await respuesta.json()
  } catch {
    datos = null
  }

  // fetch no lanza en 4xx/5xx: se revisa response.ok a mano.
  if (!respuesta.ok || (datos && datos.ok === false)) {
    const error = new Error(datos?.mensaje || 'Error en la petición')
    error.codigo = datos?.codigo || 'ERROR'
    error.datos = datos
    throw error
  }

  return datos
}

const apiReal = {
  /** GET /api/admin/estado */
  adminEstado() {
    return request('/admin/estado')
  },

  /** POST /api/admin/certificado */
  generarCertificadoAdmin(datos) {
    return request('/admin/certificado', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(datos),
    })
  },

  /**
   * POST /api/usuarios/certificado/solicitud
   * Devuelve el folio y la llave privada del usuario.
   */
  solicitarCertificado(datos) {
    return request('/usuarios/certificado/solicitud', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(datos),
    })
  },

  /**
   * GET /api/usuarios/certificado/descargar
   * Recibe folio + nombre/correo y devuelve el certificado firmado.
   */
  descargarCertificado({ folio, nombre, correo }) {
    const parametros = new URLSearchParams({ folio, nombre, correo })
    return request(`/usuarios/certificado/descargar?${parametros.toString()}`)
  },

  /**
   * POST /api/solicitudes
   * Recibe FormData: la llave privada y el certificado viajan como archivos.
   * No se fija Content-Type (el navegador lo hace con el boundary).
   */
  crearSolicitud(formData) {
    return request('/solicitudes', {
      method: 'POST',
      body: formData,
    })
  },

  /** GET /api/solicitudes */
  listarSolicitudes() {
    return request('/solicitudes')
  },

  /** GET /api/admin/solicitudes-certificado */
  listarSolicitudesCertificado() {
    return request('/admin/solicitudes-certificado')
  },

  /**
   * POST /api/admin/solicitudes-certificado/{id}/firmar
   * Recibe FormData con la llave privada del admin.
   */
  firmarSolicitudCertificado(id, formData) {
    return request(`/admin/solicitudes-certificado/${id}/firmar`, {
      method: 'POST',
      body: formData,
    })
  },
}

/**
 * Envuelve un método de los mocks para que respete el mismo contrato que
 * `request()`: un `{ ok: false }` se convierte en excepción con `codigo`, así
 * las vistas muestran el mismo mensaje con mocks y con el backend real.
 */
async function conMock(metodo, ...args) {
  const datos = await metodo(...args)

  if (datos && datos.ok === false) {
    const error = new Error(datos.mensaje || 'Error en la petición')
    error.codigo = datos.codigo || 'ERROR'
    error.datos = datos
    throw error
  }

  return datos
}

const apiMockNormalizado = Object.fromEntries(
  Object.entries(apiMock).map(([nombre, metodo]) => [
    nombre,
    (...args) => conMock(metodo, ...args),
  ]),
)

export const api = USAR_MOCKS ? apiMockNormalizado : apiReal
