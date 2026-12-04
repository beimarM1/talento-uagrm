import { etiquetaFilaInforme } from './etiquetaInforme.js'

/**
 * Evaluaciones ponderadas sin calificación en la tabla ejecutiva.
 * @param {Array<{ puntaje_bruto?: number | null, coeficiente?: number }> | undefined} tabla
 */
export function faltantesCalificacionTabla(tabla) {
  const nombres = []
  for (const fila of tabla ?? []) {
    if (fila.puntaje_bruto == null && (fila.coeficiente ?? 0) > 0) {
      nombres.push(etiquetaFilaInforme(fila))
    }
  }
  return [...new Set(nombres)]
}