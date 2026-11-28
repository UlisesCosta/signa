import { ApiError } from '@/api/httpClient'

// Estado solo en memoria del módulo: se pierde al recargar. No se persiste nada.
let certificadoActual = null

const esperar = (ms) => new Promise((r) => setTimeout(r, ms))

const bytesAleatorios = (n) => crypto.getRandomValues(new Uint8Array(n))

const aHex = (bytes, sep = '') =>
  Array.from(bytes, (b) => b.toString(16).padStart(2, '0').toUpperCase()).join(sep)

function textoABase64(texto) {
  let binario = ''
  new TextEncoder().encode(texto).forEach((b) => { binario += String.fromCharCode(b) })
  return btoa(binario)
}

function pemFalso(etiqueta, lineas = 12) {
  const cuerpo = Array.from({ length: lineas }, () =>
    btoa(String.fromCharCode(...bytesAleatorios(48)))
  ).join('\n')
  return `-----BEGIN ${etiqueta}-----\n${cuerpo}\n-----END ${etiqueta}-----\n`
}

export async function mockEstadoAdmin() {
  await esperar(600)
  return { ok: true, existe: certificadoActual !== null, certificado: certificadoActual }
}

export async function mockGenerarCertificadoAdmin(datos) {
  await esperar(1400)

  if (!datos?.commonName?.trim() || !/^[A-Z]{2}$/.test(datos?.pais ?? '')) {
    throw new ApiError({
      codigo: 'DATOS_INVALIDOS',
      mensaje: 'Los datos del certificado son inválidos. Revisa el nombre común y el país.',
      status: 422
    })
  }

  if (certificadoActual && !datos.regenerar) {
    throw new ApiError({
      codigo: 'CERT_ADMIN_EXISTENTE',
      mensaje: 'Ya existe un certificado de administrador. Confirma la regeneración para reemplazarlo.',
      status: 409
    })
  }

  const ahora = new Date()
  const hasta = new Date(ahora.getTime() + datos.diasValidez * 86400000)
  const sujeto = [
    `CN=${datos.commonName}`,
    `O=${datos.organizacion}`,
    datos.unidadOrganizacional && `OU=${datos.unidadOrganizacional}`,
    datos.localidad && `L=${datos.localidad}`,
    datos.estado && `ST=${datos.estado}`,
    `C=${datos.pais}`
  ].filter(Boolean).join(', ')

  certificadoActual = {
    sujeto,
    emisor: sujeto,
    numeroSerie: aHex(bytesAleatorios(16)),
    huellaSha256: aHex(bytesAleatorios(32), ':'),
    tamanoLlave: datos.tamanoLlave,
    validoDesde: ahora.toISOString(),
    validoHasta: hasta.toISOString()
  }

  return {
    ok: true,
    mensaje: datos.regenerar
      ? 'Se regeneraron las llaves y el certificado autofirmado del administrador.'
      : 'Se generaron las llaves y el certificado autofirmado del administrador.',
    certificado: certificadoActual,
    archivos: [
      { nombre: 'admin_llave_privada.key', mime: 'application/x-pem-file', contenidoBase64: textoABase64(pemFalso('PRIVATE KEY', 26)) },
      { nombre: 'admin_llave_publica.pem', mime: 'application/x-pem-file', contenidoBase64: textoABase64(pemFalso('PUBLIC KEY', 6)) },
      { nombre: 'admin_certificado.crt', mime: 'application/x-x509-ca-cert', contenidoBase64: textoABase64(pemFalso('CERTIFICATE', 18)) }
    ]
  }
}
