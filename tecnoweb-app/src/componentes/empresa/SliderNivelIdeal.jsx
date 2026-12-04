import { posicionBurbujaSlider } from '../../utilidades/perfil16pfEmpresa.js'

export default function SliderNivelIdeal({ inputId, etiqueta, valor, onChange, textoBajo, textoAlto, descripcion }) {
  const numero = Number(valor ?? 5)

  return (
    <li className="perfil-slider perfil-slider--compacto">
      <div className="perfil-slider__cabecera">
        <span className="perfil-slider__etiqueta" id={`${inputId}-etiqueta`}>
          {etiqueta}
        </span>
        <span className="perfil-slider__valor" aria-hidden>
          {numero}
        </span>
      </div>

      {descripcion ? <p className="perfil-slider__descripcion">{descripcion}</p> : null}

      <div className="perfil-slider__range">
        <span className="perfil-slider__burbuja" style={{ left: posicionBurbujaSlider(numero) }} aria-hidden>
          {numero}
        </span>
        <input
          id={inputId}
          className="perfil-slider__control"
          type="range"
          min={1}
          max={10}
          step={1}
          value={numero}
          onChange={(evento) => onChange(Number(evento.target.value))}
          aria-labelledby={`${inputId}-etiqueta`}
          aria-valuemin={1}
          aria-valuemax={10}
          aria-valuenow={numero}
          aria-describedby={textoBajo || textoAlto ? `${inputId}-polos` : undefined}
        />
      </div>

      {(textoBajo || textoAlto) && (
        <div id={`${inputId}-polos`} className="perfil-slider__polos">
          <span className="perfil-slider__polo perfil-slider__polo--izq">{textoBajo}</span>
          <span className="perfil-slider__polo perfil-slider__polo--der">{textoAlto}</span>
        </div>
      )}
    </li>
  )
}