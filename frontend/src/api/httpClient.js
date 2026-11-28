const BASE_URL = (import.meta.env.VITE_API_URL ?? '').replace(/\/$/, '')

export class ApiError extends Error {
  constructor({ codigo = 'ERROR_DESCONOCIDO', mensaje = 'Ocurrió un error inesperado.', status = 0 } = {}) {
    super(mensaje)
    this.name = 'ApiError'
    this.codigo = codigo
    this.mensaje = mensaje
    this.status = status
  }
}

export async function apiRequest(path, { method = 'GET', body, signal } = {}) {
  let response
  try {
    response = await fetch(`${BASE_URL}${path}`, {
      method,
      headers: {
        Accept: 'application/json',
        ...(body !== undefined && { 'Content-Type': 'application/json' })
      },
      body: body !== undefined ? JSON.stringify(body) : undefined,
      signal
    })
  } catch (err) {
    if (err?.name === 'AbortError') throw err
    throw new ApiError({
      codigo: 'ERROR_RED',
      mensaje: 'No se pudo conectar con el servidor. Verifica que la API esté en ejecución.'
    })
  }

  let data = null
  const texto = await response.text()
  if (texto) {
    try { data = JSON.parse(texto) } catch { data = null }
  }

  if (!response.ok || data?.ok === false) {
    throw new ApiError({
      codigo: data?.codigo ?? `HTTP_${response.status}`,
      mensaje: data?.mensaje ?? `El servidor respondió con un error (${response.status}).`,
      status: response.status
    })
  }

  if (data === null) {
    throw new ApiError({
      codigo: 'RESPUESTA_INVALIDA',
      mensaje: 'La respuesta del servidor no tiene un formato válido.',
      status: response.status
    })
  }

  return data
}