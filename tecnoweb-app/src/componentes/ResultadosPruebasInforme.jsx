const FAMILIAS = {
  PERSONALIDAD: 'Personalidad',
  INTELIGENCIA: 'Inteligencia',
  HABILIDAD_BLANDA: 'Habilidades blandas',
  HABILIDAD_ESPECIFICA: 'Habilidad específica',
}

function texto(valor, sufijo = '') {
  if (valor === null || valor === undefined || valor === '') return '—'
  return `${valor}${sufijo}`
}

function etiquetaFamilia(prueba) {
  if (prueba.familia && FAMILIAS[prueba.familia]) return FAMILIAS[prueba.familia]
  if (prueba.codigo === 'PPA') return 'Promedio académico'
  if (prueba.codigo === 'CV_ANALISIS') return 'Currículum'
  if (prueba.codigo === 'ENTREVISTA') return 'Entrevista'
  return prueba.tipo === 'TEST' ? 'Prueba' : 'Evaluación'
}

export default function ResultadosPruebasInforme({ pruebas }) {
  if (!pruebas?.length) return null

  return (
    <section className="informe-pruebas" aria-labelledby="titulo-pruebas-rendidas">
      <h3 id="titulo-pruebas-rendidas" className="informe-pruebas__titulo">
        Pruebas realizadas
      </h3>
      <p className="informe-pruebas__intro">
        Resultados de todas las pruebas y evaluaciones del expediente.
      </p>
      <div className="informe-pruebas__lista">
        {pruebas.map((prueba) => (
          <article key={`${prueba.codigo}-${prueba.nombre}`} className="informe-pruebas__item">
            <header className="informe-pruebas__cabecera">
              <div>
                <p className="informe-pruebas__familia">{etiquetaFamilia(prueba)}</p>
                <h4>{prueba.nombre}</h4>
              </div>
              <strong className="informe-pruebas__puntaje">
                {prueba.puntaje == null ? 'Pendiente' : `${texto(prueba.puntaje)} / 100`}
              </strong>
            </header>
            <dl className="informe-pruebas__datos">
              {prueba.respondidas != null && (
                <>
                  <dt>Respondidas</dt>
                  <dd>
                    {prueba.respondidas}
                    {prueba.esperadas != null ? ` / ${prueba.esperadas}` : ''}
                  </dd>
                </>
              )}
              <dt>Puntaje bruto</dt>
              <dd>
                {prueba.puntaje_bruto == null
                  ? '—'
                  : `${texto(prueba.puntaje_bruto)}${prueba.puntaje_maximo != null ? ` / ${texto(prueba.puntaje_maximo)}` : ''}`}
              </dd>
              <dt>Estado</dt>
              <dd>{prueba.estado ?? '—'}</dd>
            </dl>
            {prueba.familia !== 'PERSONALIDAD' && prueba.dimensiones?.length > 0 && (
              <ul className="informe-pruebas__detalle">
                {prueba.dimensiones.map((dimension) => (
                  <li key={`${prueba.codigo}-${dimension.factor ?? dimension.nombre}`}>
                    <span>{dimension.factor ? `${dimension.factor} · ${dimension.nombre}` : dimension.nombre}</span>
                    <strong>{texto(dimension.valor)}</strong>
                  </li>
                ))}
              </ul>
            )}
            {prueba.criterios?.length > 0 && (
              <ul className="informe-pruebas__detalle">
                {prueba.criterios.map((criterio) => (
                  <li key={`${prueba.codigo}-${criterio.nombre}`}>
                    <span>{criterio.nombre}</span>
                    <strong>
                      {criterio.puntaje == null
                        ? 'Sin calificar'
                        : `${texto(criterio.puntaje)}${criterio.maximo != null ? ` / ${texto(criterio.maximo)}` : ''}`}
                    </strong>
                  </li>
                ))}
              </ul>
            )}
          </article>
        ))}
      </div>
    </section>
  )
}
