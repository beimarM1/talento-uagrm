import { metaHabilidadBlanda } from '../../utilidades/habilidadesBlandasEmpresa.js'
import LeyendaEscalasPerfil from './LeyendaEscalasPerfil.jsx'
import SliderNivelIdeal from './SliderNivelIdeal.jsx'

export default function FormularioHabilidadesBlandas({ dimensiones, niveles, onCambiarNivel, errorNiveles }) {
  return (
    <fieldset className="grupo grupo--perfil-ideal">
      <legend className="perfil-ideal__legend">Habilidades blandas</legend>

      <LeyendaEscalasPerfil />

      <p className="perfil-ideal__intro" role="note">
        Para cada competencia, elige el nivel ideal del <strong>1 al 10</strong> según lo que necesitas en el puesto.
      </p>

      {errorNiveles && <p className="campo__error">{errorNiveles}</p>}

      <ul className="perfil-ideal__lista">
        {dimensiones.map((dimension) => {
          const meta = metaHabilidadBlanda(dimension.codigo)
          const inputId = `hb-${dimension.dimension_id}`

          return (
            <SliderNivelIdeal
              key={dimension.dimension_id}
              inputId={inputId}
              etiqueta={dimension.nombre}
              valor={niveles[dimension.dimension_id] ?? 5}
              onChange={(valor) => onCambiarNivel(dimension.dimension_id, valor)}
              descripcion={meta?.descripcion}
              textoBajo={meta?.polo_bajo ?? 'Nivel bajo.'}
              textoAlto={meta?.polo_alto ?? 'Nivel alto.'}
            />
          )
        })}
      </ul>
    </fieldset>
  )
}