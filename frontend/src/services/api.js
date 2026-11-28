/**
 * Cliente de la API de Signa.
 *
 * Reglas (README):
 * - `fetch` nativo (sin Axios).
 * - Se revisa `response.ok`: fetch NO lanza error en 4xx/5xx.
 * - Los errores llegan con el formato unificado { ok:false, codigo, mensaje }.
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
  const respuesta = await fetch(`${BASE_URL}${ruta}`, opciones)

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

  /** POST /api/usuarios/certificado */
  generarCertificadoUsuario(datos) {
    return request('/usuarios/certificado', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(datos),
    })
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
}

export const api = USAR_MOCKS ? apiMock : apiReal
