/**
 * Utilidades para disparar descargas de archivos en el navegador.
 *
 * El backend devuelve el contenido de los archivos en base64 (ver README);
 * estas funciones convierten ese contenido y disparan la descarga sin
 * recargar la página.
 */

/**
 * Dispara la descarga de un único archivo a partir de contenido base64.
 *
 * @param {string} base64 Contenido del archivo en base64.
 * @param {string} nombre Nombre con el que se descarga.
 * @param {string} [mime='application/octet-stream'] Tipo MIME del archivo.
 */
export function descargarBase64(base64, nombre, mime = 'application/octet-stream') {
  const binario = atob(base64)
  const bytes = new Uint8Array(binario.length)
  for (let i = 0; i < binario.length; i++) {
    bytes[i] = binario.charCodeAt(i)
  }

  const blob = new Blob([bytes], { type: mime })
  const url = URL.createObjectURL(blob)

  const enlace = document.createElement('a')
  enlace.href = url
  enlace.download = nombre
  document.body.appendChild(enlace)
  enlace.click()
  enlace.remove()

  URL.revokeObjectURL(url)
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
