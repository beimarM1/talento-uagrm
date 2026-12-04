/** Textos y reglas de presentación del panel empresa (solo frontend). */

export const ESTADOS_VACANTE_EMPRESA = {
  PENDIENTE_PAGO: { etiqueta: 'Pendiente de pago', tonalidad: 'advertencia' },
  PENDIENTE_CANDIDATOS: { etiqueta: 'Pago listo — completar solicitud', tonalidad: 'info' },
  PENDIENTE_APROBACION: { etiqueta: 'Pendiente de revisión', tonalidad: 'violeta' },
  EN_CURSO: { etiqueta: 'En curso', tonalidad: 'exito' },
}

export function etiquetaEstadoVacante(codigo) {
  return ESTADOS_VACANTE_EMPRESA[codigo]?.etiqueta ?? codigo?.replaceAll('_', ' ') ?? ''
}

export function claseBadgeEstadoVacante(codigo) {
  const tonalidad = ESTADOS_VACANTE_EMPRESA[codigo]?.tonalidad ?? 'neutro'
  return `vacante-estado vacante-estado--${tonalidad}`
}

/** Capitalización visual del cargo (no altera lo guardado en API). */
export function mostrarCargo(cargo) {
  if (!cargo?.trim()) return cargo ?? ''
  return cargo
    .trim()
    .split(/\s+/)
    .map((palabra) => palabra.charAt(0).toUpperCase() + palabra.slice(1).toLowerCase())
    .join(' ')
}

export function textoVacantes(cantidad) {
  const n = Number(cantidad) || 0
  return n === 1 ? '1 vacante' : `${n} vacantes`
}

export function textoCandidatosEvaluando(cantidad) {
  const n = Number(cantidad) || 0
  if (n === 0) return ''
  return n === 1 ? '1 candidato evaluando' : `${n} candidatos evaluando`
}

export function textoCandidatosSinPagar(cantidad) {
  const n = Number(cantidad) || 0
  if (n === 0) return ''
  return n === 1 ? '1 candidato sin pagar' : `${n} candidatos sin pagar`
}

export function textoCandidatosConAcceso(cantidad) {
  const n = Number(cantidad) || 0
  return n === 1 ? '1 candidato con acceso' : `${n} candidatos con acceso`
}

/** Sin cambiar API: informe cuando la postulación ya cerró evaluación. */
export function informeEmpresaDisponible(estadoEvaluacion) {
  if (!estadoEvaluacion) return false
  const terminales = ['Evaluación aprobada', 'No aprobada', 'Retirada']
  return terminales.includes(estadoEvaluacion)
}