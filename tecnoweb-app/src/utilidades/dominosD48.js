/** Formato de ficha en banco: [arriba|abajo] con dígitos 0–6. */
export function textoFichaDomino(arriba, abajo) {
  return `[${arriba}|${abajo}]`
}

export function parseFichaDomino(texto) {
  if (typeof texto !== 'string') return null
  const coincidencia = /^\[([0-6])\|([0-6])\]$/.exec(texto.trim())
  if (!coincidencia) return null

  return {
    arriba: Number(coincidencia[1]),
    abajo: Number(coincidencia[2]),
  }
}

export function opcionIdParaFicha(opciones, arriba, abajo) {
  if (arriba == null || abajo == null || !Array.isArray(opciones)) return null
  const objetivo = textoFichaDomino(arriba, abajo)

  return opciones.find((opc) => opc.texto === objetivo)?.id ?? null
}

/** Opción con puntaje 1.00 (solo banco / corrección). */
export function claveDominoDesdeOpciones(opciones) {
  if (!Array.isArray(opciones)) return null
  const correcta = opciones.find((opc) => Number(opc.puntaje) === 1)
  if (!correcta?.texto) return null

  return {
    texto: correcta.texto,
    mitades: parseFichaDomino(correcta.texto),
  }
}

export const PUNTOS_DOMINO = [0, 1, 2, 3, 4, 5, 6]

/** Genera las 49 opciones del banco a partir de la mitad superior e inferior correctas. */
export function opcionesBancoDesdeClave(arriba, abajo, opcionesExistentes = null) {
  const lista = []
  for (let a = 0; a <= 6; a += 1) {
    for (let b = 0; b <= 6; b += 1) {
      const texto = textoFichaDomino(a, b)
      const existente = opcionesExistentes?.find((opc) => opc.texto === texto)
      lista.push({
        id: existente?.id,
        etiqueta: `${a}_${b}`,
        texto,
        puntaje: a === arriba && b === abajo ? 1 : 0,
      })
    }
  }

  return lista
}