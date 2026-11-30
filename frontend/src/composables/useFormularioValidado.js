import { reactive, computed } from 'vue'

/**
 * Formulario controlado con validación en tiempo real.
 *
 * @param {object} valoresIniciales Estado inicial de los campos.
 * @param {object} reglas { campo: [ { validar: (valor, datos) => boolean, mensaje } ] }
 */
export function useFormularioValidado(valoresIniciales, reglas) {
  const datos = reactive({ ...valoresIniciales })
  const tocado = reactive(
    Object.fromEntries(Object.keys(valoresIniciales).map((k) => [k, false])),
  )
  const intentos = reactive({ envios: 0 })

  const errores = computed(() => {
    const e = {}
    for (const campo in reglas) {
      for (const regla of reglas[campo]) {
        if (!regla.validar(datos[campo], datos)) {
          e[campo] = regla.mensaje
          break
        }
      }
    }
    return e
  })

  // Error visible: campo inválido Y (tocado por blur O ya se intentó enviar).
  const errorVisible = computed(() => {
    const vis = {}
    for (const campo in reglas) {
      const habilitado = tocado[campo] || intentos.envios > 0
      vis[campo] = habilitado ? errores.value[campo] ?? null : null
    }
    return vis
  })

  const esValido = computed(() => Object.keys(errores.value).length === 0)

  function marcarTocado(campo) {
    tocado[campo] = true
  }

  // Limpia los datos y el estado de validación (sin dejar campos marcados en rojo).
  function reiniciar() {
    Object.assign(datos, valoresIniciales)
    for (const campo in tocado) tocado[campo] = false
    intentos.envios = 0
  }

  function alEnviar(fn) {
    intentos.envios++
    if (!esValido.value) {
      const primero = Object.keys(reglas).find((c) => errores.value[c])
      document.querySelector(`[name="${primero}"]`)?.focus()
      return
    }
    return fn()
  }

  return { datos, errores, errorVisible, esValido, marcarTocado, reiniciar, alEnviar }
}