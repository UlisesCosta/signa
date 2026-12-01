/**
 * Catálogo único de mensajes de error de la API.
 *
 * Cada entrada tiene un `mensaje` corto (para una alerta de una línea) y un
 * arreglo `pasos` con las acciones concretas que puede hacer la persona.
 * El detalle va en `pasos`, nunca en `mensaje`.
 *
 * Reglas:
 * - Español neutro: tuteo, sin voseo ni regionalismos.
 * - No se inventa estado del backend. Si un código no está acá se muestra el
 *   mensaje que devolvió el servidor.
 * - Nunca se muestra el código técnico al usuario: no le sirve para decidir
 *   qué hacer y parece jerga interna.
 * - `mensaje: null` significa "usa el texto que devolvió el servidor", que en
 *   esos casos es más preciso (por ejemplo las reglas de validación campo por
 *   campo).
 */

export const MENSAJES_ERROR = {
  SIN_CERT_ADMIN: {
    mensaje: 'Todavía no existe un certificado de administrador.',
    pasos: [
      'Si eres el administrador, genéralo en el panel de administrador.',
      'Si no, pídele al administrador que lo genere antes de continuar.',
    ],
  },
  ERROR_CRIPTO: {
    mensaje: 'No se pudieron generar las llaves del certificado.',
    pasos: [
      'Vuelve a intentarlo en unos segundos.',
      'Si el problema continúa, avisa al equipo.',
    ],
  },
  LLAVE_ADMIN_INVALIDA: {
    mensaje: 'La llave no corresponde al certificado del administrador.',
    pasos: [
      'Usa el archivo admin_llave_privada.key que descargaste al generar el certificado.',
      'Comprueba que no sea la llave pública ni el certificado.',
    ],
  },
  FOLIO_INVALIDO: {
    mensaje: 'No encontramos una solicitud con esos datos.',
    pasos: [
      'Comprueba que el folio esté completo, sin espacios.',
      'Escribe el nombre tal como lo ingresaste al solicitar el certificado.',
      'Escribe el correo tal como lo ingresaste al solicitar el certificado.',
    ],
  },
  FOLIO_CADUCADO: {
    mensaje: 'Ese folio ya se usó y no se puede volver a consultar.',
    pasos: ['Solicita un certificado nuevo para obtener otro folio.'],
  },
  SOLICITUD_PENDIENTE: {
    mensaje: 'El administrador todavía no firmó tu solicitud.',
    pasos: [
      'Vuelve a consultar más tarde con el mismo folio.',
      'No necesitas solicitar un folio nuevo.',
    ],
  },
  SOLICITUD_YA_FIRMADA: {
    mensaje: 'Esa solicitud ya estaba firmada.',
    pasos: ['Actualiza la lista para ver las que siguen pendientes.'],
  },
  SOLICITUD_NO_ENCONTRADA: {
    mensaje: 'Esa solicitud ya no está en la lista.',
    pasos: ['Actualiza la lista para ver las solicitudes pendientes.'],
  },
  CERTIFICADO_NO_DISPONIBLE: {
    mensaje: 'La solicitud está firmada, pero no se encontró el certificado.',
    pasos: ['Avisa al administrador para que lo revise.'],
  },
  CERTIFICADO_INVALIDO: {
    mensaje: 'No se pudo leer el archivo del certificado.',
    pasos: [
      'Súbelo en formato .crt o .pem.',
      'Comprueba que sea el certificado y no la llave.',
    ],
  },
  CERTIFICADO_NO_EMITIDO_POR_ADMIN: {
    mensaje: 'Ese certificado no lo emitió el administrador de este sistema.',
    pasos: ['Descarga tu certificado con el folio y vuelve a firmar la solicitud.'],
  },
  CERTIFICADO_NO_VIGENTE: {
    mensaje: 'Tu certificado dejó de ser válido porque el administrador regeneró su llave.',
    pasos: [
      'Solicita un certificado nuevo.',
      'Con ese certificado, vuelve a firmar la solicitud.',
    ],
  },
  LLAVE_INVALIDA: {
    mensaje: 'La llave privada no corresponde a ese certificado.',
    pasos: [
      'Usa la llave que se descargó junto con el certificado.',
      'Comprueba que no estés usando la llave del administrador.',
    ],
  },
  VALIDACION: {
    // El servidor devuelve el campo exacto que falló: se muestra ese texto.
    mensaje: null,
    pasos: ['Corrige los campos marcados y vuelve a enviar.'],
  },
  ERROR_SOLICITUD: {
    mensaje: 'No pudimos validar los archivos de la solicitud.',
    pasos: [
      'Comprueba que el certificado sea el tuyo, en formato .crt.',
      'Comprueba que la llave privada sea la que se descargó con ese certificado, en formato .key.',
      'Vuelve a enviar la solicitud.',
    ],
  },
  ERROR_RED: {
    mensaje: 'No hay conexión con el servidor.',
    pasos: [
      'Revisa tu conexión y que la API esté en ejecución.',
      'Vuelve a intentarlo.',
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
  const mensajeServidor = typeof error?.message === 'string' ? error.message.trim() : ''

  if (entrada) {
    return {
      mensaje: entrada.mensaje ?? (mensajeServidor || mensajePorDefecto),
      pasos: [...(entrada.pasos ?? [])],
    }
  }

  return { mensaje: mensajeServidor || mensajePorDefecto, pasos: [] }
}
