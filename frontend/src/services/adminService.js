import { apiRequest } from '@/api/httpClient'
import { mockEstadoAdmin, mockGenerarCertificadoAdmin } from '@/mocks/adminMocks'

const USE_MOCKS = import.meta.env.VITE_USE_MOCKS === 'true'

export const ADMIN_ENDPOINTS = {
  estado: '/api/admin/estado',
  certificado: '/api/admin/certificado'
}

/** @returns {Promise<{ ok: true, existe: boolean, certificado: object|null }>} */
export function obtenerEstadoAdmin({ signal } = {}) {
  if (USE_MOCKS) return mockEstadoAdmin()
  return apiRequest(ADMIN_ENDPOINTS.estado, { signal })
}

/** @returns {Promise<{ ok: true, mensaje: string, certificado: object, archivos: Array<{nombre:string, mime:string, contenidoBase64:string}> }>} */
export function generarCertificadoAdmin(datos) {
  if (USE_MOCKS) return mockGenerarCertificadoAdmin(datos)
  return apiRequest(ADMIN_ENDPOINTS.certificado, { method: 'POST', body: datos })
}
