import { BLOQUES_16PF_EMPRESA, metaFactor16Pf } from '../../utilidades/perfil16pfEmpresa.js'
import LeyendaEscalasPerfil from './LeyendaEscalasPerfil.jsx'
import SliderNivelIdeal from './SliderNivelIdeal.jsx'

export default function FormularioPerfil16Pf({ catalogoPersonalidad, niveles, onCambiarNivel, errorNiveles }) {
  const porId = Object.fromEntries(catalogoPersonalidad.map((d) => [d.codigo, d]))

  return (
    <fieldset className="grupo grupo--perfil-ideal">
      <legend className="perfil-ideal__legend">Personalidad (16PF)</legend>

      <LeyendaEscalasPerfil />

      <p className="perfil-ideal__intro" role="note">
        Para cada factor, elige el nivel deseado del <strong>1 al 10</strong> según el perfil que buscas.
      </p>

      {errorNiveles && <p className="campo__error">{errorNiveles}</p>}

      {BLOQUES_16PF_EMPRESA.map((bloque) => (
        <section
          key={bloque.titulo}
          className="perfil-ideal__bloque"
          aria-labelledby={`bloque-16pf-${bloque.titulo}`}
        >
          <h3 id={`bloque-16pf-${bloque.titulo}`} className="perfil-ideal__bloque-titulo">
            {bloque.titulo}
          </h3>

          <ul className="perfil-ideal__lista">
            {bloque.factores.map((codigo) => {
              const dimension = porId[codigo]
              if (!dimension) return null
              const meta = metaFactor16Pf(codigo)
              const inputId = `pf-${dimension.dimension_id}`

              return (
                <SliderNivelIdeal
                  key={dimension.dimension_id}
                  inputId={inputId}
                  etiqueta={meta?.nombre ?? dimension.nombre}
                  valor={niveles[dimension.dimension_id] ?? 5}
                  onChange={(valor) => onCambiarNivel(dimension.dimension_id, valor)}
                  textoBajo={meta?.polo_bajo ?? 'Polo bajo.'}
                  textoAlto={meta?.polo_alto ?? 'Polo alto.'}
                />
              )
            })}
          </ul>
        </section>
      ))}
    </fieldset>
  )
}