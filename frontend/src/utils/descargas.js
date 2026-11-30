/**
 * Utilidades para disparar descargas de archivos en el navegador.
 *
 * El backend devuelve el contenido de los archivos en base64 (ver README);
 * estas funciones convierten ese contenido y disparan la descarga sin
 * recargar la página.
 */

/**
 * Convierte contenido base64 en un Blob.
 *
 * @param {string} base64 Contenido del archivo en base64.
 * @param {string} [mime='application/octet-stream'] Tipo MIME del Blob.
 * @returns {Blob}
 */
export function base64ABlob(base64, mime = 'application/octet-stream') {
  const limpio = String(base64).replace(/\s+/g, '')
  const binario = atob(limpio)
  const bytes = new Uint8Array(binario.length)
  for (let i = 0; i < binario.length; i++) {
    bytes[i] = binario.charCodeAt(i)
  }
  return new Blob([bytes], { type: mime })
}

/**
 * Dispara la descarga de un Blob con el nombre indicado.
 *
 * @param {Blob} blob Contenido del archivo.
 * @param {string} nombre Nombre con el que se descarga.
 */
export function descargarBlob(blob, nombre) {
  const url = URL.createObjectURL(blob)
  const enlace = document.createElement('a')
  enlace.href = url
  enlace.download = nombre
  enlace.rel = 'noopener'
  enlace.style.display = 'none'
  document.body.appendChild(enlace)
  enlace.click()
  enlace.remove()
  setTimeout(() => URL.revokeObjectURL(url), 1000)
}

/**
 * Dispara la descarga de un único archivo a partir de contenido base64.
 *
 * @param {string} base64 Contenido del archivo en base64.
 * @param {string} nombre Nombre con el que se descarga.
 * @param {string} [mime='application/octet-stream'] Tipo MIME del archivo.
 */
export function descargarBase64(base64, nombre, mime = 'application/octet-stream') {
  descargarBlob(base64ABlob(base64, mime), nombre)
}

/**
 * Dispara la descarga de varios archivos base64 con una pausa entre cada uno
 * para que el navegador no bloquee las descargas múltiples.
 *
 * @param {Array<{nombre: string, contenidoBase64: string, mime?: string}>} archivos
 * @param {number} [pausaMs=400] Pausa en milisegundos entre descargas.
 */
export async function descargarArchivosBase64(archivos, pausaMs = 400) {
  for (const [i, archivo] of archivos.entries()) {
    descargarBase64(archivo.contenidoBase64, archivo.nombre, archivo.mime)
    if (i < archivos.length - 1) {
      await new Promise((r) => setTimeout(r, pausaMs))
    }
  }
}

/**
 * Dispara la descarga de los tres archivos del certificado:
 * llave privada, llave pública y certificado.
 *
 * @param {object} archivos Objeto `{ llave_privada, llave_publica, certificado }`
 *                          con cada contenido en base64.
 * @param {string} prefijo  Prefijo de los nombres (ej. 'admin', 'usuario').
 */
export function descargarTresArchivos(archivos, prefijo = 'archivo') {
  if (!archivos) {
    return
  }

  descargarBase64(archivos.llave_privada, `${prefijo}_llave_privada.pem`, 'application/x-pem-file')
  descargarBase64(archivos.llave_publica, `${prefijo}_llave_publica.pem`, 'application/x-pem-file')
  descargarBase64(archivos.certificado, `${prefijo}_certificado.pem`, 'application/x-pem-file')
}