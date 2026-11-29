export function base64ABlob(base64, mime = 'application/octet-stream') {
  const limpio = String(base64).replace(/\s+/g, '')
  const binario = atob(limpio)
  const bytes = new Uint8Array(binario.length)
  for (let i = 0; i < binario.length; i++) bytes[i] = binario.charCodeAt(i)
  return new Blob([bytes], { type: mime })
}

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

export function descargarBase64(nombre, base64, mime) {
  descargarBlob(base64ABlob(base64, mime), nombre)
}

// Pausa entre descargas para que el navegador no bloquee descargas múltiples
export async function descargarArchivosBase64(archivos, pausaMs = 400) {
  for (const [i, archivo] of archivos.entries()) {
    descargarBase64(archivo.nombre, archivo.contenidoBase64, archivo.mime)
    if (i < archivos.length - 1) await new Promise((r) => setTimeout(r, pausaMs))
  }
}
