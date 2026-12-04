import { claseBadgeEstadoVacante, etiquetaEstadoVacante } from '../../utilidades/empresaPresentacion.js'

export default function EtiquetaEstadoVacante({ codigo }) {
  if (!codigo) return null
  return (
    <span className={claseBadgeEstadoVacante(codigo)}>{etiquetaEstadoVacante(codigo)}</span>
  )
}