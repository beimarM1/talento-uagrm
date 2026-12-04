import { ESCALAS_PERFIL_IDEAL } from '../../utilidades/perfilIdealEscalas.js'

export default function LeyendaEscalasPerfil() {
  return (
    <p className="perfil-ideal__escalas-linea" role="note" aria-label="Significado de la escala del 1 al 10">
      {ESCALAS_PERFIL_IDEAL.map((item, indice) => (
        <span key={item.rango} className="perfil-ideal__escala-item">
          {indice > 0 ? <span className="perfil-ideal__escala-sep" aria-hidden="true" /> : null}
          <strong>{item.rango}</strong> {item.etiqueta}
          <span className="perfil-ideal__escala-desc"> — {item.descripcion}</span>
        </span>
      ))}
    </p>
  )
}