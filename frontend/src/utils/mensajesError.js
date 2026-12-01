/**
 * Catálogo único de mensajes de error de la API.
 *
 * Cada entrada tiene un `mensaje` corto (para una alerta de una línea) y un
 * arreglo `pasos` con las acciones concretas que puede hacer la persona.
 * El detalle va en `pasos`, nunca en `mensaje`.
 *
 * Regla de oro: no se inventa estado del backend. Si un código no está acá se
 * muestra el mensaje que devolvió el servidor.
 */

export const MENSAJES_ERROR = {
  SIN_CERT_ADMIN: {
    mensaje: 'Todavía no existe un certificado de administrador.',
    pasos: [
      'Si sos el administrador, generalo en el panel de administrador.',
      'Si no, pedile al administrador que lo genere antes de continuar.',
    ],
  },
  ERROR_CRIPTO: {
    mensaje: 'No se pudieron generar las llaves del certificado.',
    pasos: [
      'Volvé a intentarlo en unos segundos.',
      'Si el problema sigue, avisale al equipo.',
    ],
  },
  LLAVE_ADMIN_INVALIDA: {
    mensaje: 'Esa llave no sirve para firmar la solicitud.',
    pasos: [
      'Usá el archivo admin_llave_privada.key que descargaste al generar el certificado del administrador.',
    ],
  },
  FOLIO_INVALIDO: {
    mensaje: 'No encontramos una solicitud con esos datos.',
    pasos: [
      'Revisá que el folio esté completo, sin espacios.',
      'Escribí el nombre igual que al solicitar el certificado.',
      'Escribí el correo igual que al solicitar el certificado.',
    ],
  },
  FOLIO_CADUCADO: {
    mensaje: 'Ese folio ya se usó y no se puede volver a consultar.',
    pasos: ['Solicitá un certificado nuevo para obtener otro folio.'],
  },
  SOLICITUD_PENDIENTE: {
    mensaje: 'El administrador todavía no firmó tu solicitud.',
    pasos: [
      'Volvé a consultar más tarde con el mismo folio.',
      'No necesitás pedir un folio nuevo.',
    ],
  },
  SOLICITUD_YA_FIRMADA: {
    mensaje: 'Esa solicitud ya estaba firmada.',
    pasos: ['Actualizá la lista para ver las que siguen pendientes.'],
  },
  SOLICITUD_NO_ENCONTRADA: {
    mensaje: 'Esa solicitud ya no está en la lista.',
    pasos: ['Actualizá la lista para ver las solicitudes pendientes.'],
  },
  CERTIFICADO_NO_DISPONIBLE: {
    mensaje: 'La solicitud está firmada, pero no se encontró el certificado.',
    pasos: ['Avisale al administrador para que lo revise.'],
  },
  CERTIFICADO_INVALIDO: {
    mensaje: 'No se pudo leer el archivo del certificado.',
    pasos: ['Subilo en formato .crt o .pem.'],
  },
  CERTIFICADO_NO_EMITIDO_POR_ADMIN: {
    mensaje: 'Ese certificado no lo emitió el administrador de este sistema.',
    pasos: ['Descargá tu certificado con el folio y volvé a firmar la solicitud.'],
  },
  CERTIFICADO_NO_VIGENTE: {
    mensaje: 'Tu certificado dejó de servir: el administrador regeneró su llave.',
    pasos: [
      'Solicitá un certificado nuevo.',
      'Con ese certificado, volvé a firmar la solicitud.',
    ],
  },
  LLAVE_INVALIDA: {
    mensaje: 'La llave privada no corresponde a ese certificado.',
    pasos: ['Usá la llave que se descargó junto con el certificado.'],
  },
  VALIDACION: {
    mensaje: 'Revisá los datos del formulario.',
    pasos: ['Corregí los campos marcados y volvé a enviar.'],
  },
  ERROR_SOLICITUD: {
    mensaje: 'No se pudo registrar la solicitud.',
    pasos: [
      'Volvé a intentarlo en unos segundos.',
      'Si el problema sigue, avisale al administrador.',
    ],
  },
  ERROR_RED: {
    mensaje: 'No hay conexión con el servidor.',
    pasos: [
      'Revisá tu conexión y que la API esté en ejecución.',
      'Volvé a intentarlo.',
    ],
  },
}

/**
 * Traduce un error de la API a texto para la persona.
 *
 * @param {unknown} error Error de `services/api.js` (lleva `codigo`).
 * @param {string} [mensajePorDefecto] Texto si no hay código conocido ni mensaje del servidor.
 * @returns {{ mensaje: string, pasos: string[] }}
 */
export function traducirError(error, mensajePorDefecto = 'Ocurrió un error inesperado.') {
  const codigo = error?.codigo
  const entrada = codigo ? MENSAJES_ERROR[codigo] : undefined

  if (entrada) {
    return { mensaje: entrada.mensaje, pasos: [...(entrada.pasos ?? [])] }
  }

  const mensajeServidor = typeof error?.message === 'string' ? error.message.trim() : ''
  return { mensaje: mensajeServidor || mensajePorDefecto, pasos: [] }
}
