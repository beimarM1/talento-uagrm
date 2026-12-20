import { nombreFactor16Pf } from '../utilidades/glosario16pf.js'

const MARGEN = { arriba: 28, derecha: 16, abajo: 38, izquierda: 48 }
const ALTO_GRAFICO = 280
const ALTO_GRAFICO_COMPACTO = 200

const HORIZONTAL = {
  margenArriba: 22,
  margenAbajo: 18,
  margenDerecha: 16,
  anchoEtiquetas: 176,
  anchoGrafico: 420,
  altoFila: 28,
}

function valorEnEje(valor) {
  if (valor === null || valor === undefined || Number.isNaN(Number(valor))) return null
  return Math.max(0, Math.min(10, Number(valor)))
}

function GraficoHorizontal({ datos, compacto, aproximacion, personalidadCompleta }) {
  const { margenArriba, margenAbajo, margenDerecha, anchoEtiquetas, anchoGrafico, altoFila } = HORIZONTAL
  const ancho = anchoEtiquetas + anchoGrafico + margenDerecha
  const alto = margenArriba + datos.length * altoFila + margenAbajo
  const chartLeft = anchoEtiquetas
  const chartRight = chartLeft + anchoGrafico

  function xChart(valor) {
    const v = valorEnEje(valor)
    if (v === null) return null
    return chartLeft + (v / 10) * anchoGrafico
  }

  function yFila(indice) {
    return margenArriba + indice * altoFila + altoFila / 2
  }

  function puntosSerie(clave) {
    return datos
      .map((fila, indice) => {
        const x = xChart(fila[clave])
        if (x === null) return null
        return `${x},${yFila(indice)}`
      })
      .filter(Boolean)
      .join(' ')
  }

  function marcasSerie(clave, clase) {
    return datos.map((fila, indice) => {
      const x = xChart(fila[clave])
      if (x === null) return null
      const titulo = nombreFactor16Pf(fila)
      const valor = Number(fila[clave]).toFixed(1)

      return (
        <circle
          key={`${clave}-${fila.codigo ?? indice}`}
          cx={x}
          cy={yFila(indice)}
          r={compacto ? 3.5 : 4}
          className={`informe-ejecutivo__punto informe-ejecutivo__punto--${clase}`}
        >
          <title>{`${titulo}: ${clave === 'esten_ideal' ? 'Ideal' : 'Real'} ${valor}`}</title>
        </circle>
      )
    })
  }

  const ideal = puntosSerie('esten_ideal')
  const real = puntosSerie('esten_real')
  const rejilla = [0, 2, 4, 6, 8, 10]
  const yMediaAlto = margenArriba + altoFila * 0.1
  const yMediaBajo = margenArriba + datos.length * altoFila - altoFila * 0.1
  const xMedia4 = xChart(4)
  const xMedia7 = xChart(7)

  return (
    <figure className="informe-ejecutivo__grafico informe-ejecutivo__grafico--horizontal" aria-labelledby="titulo-perfil-lineas">
      <div className="informe-ejecutivo__grafico-cabecera">
        <figcaption id="titulo-perfil-lineas" className="informe-ejecutivo__grafico-titulo">
          Perfil de personalidad
        </figcaption>
        {personalidadCompleta && aproximacion != null && (
          <span className="informe-ejecutivo__grafico-badge">Coincidencia {aproximacion}%</span>
        )}
        {!personalidadCompleta && (
          <span className="informe-ejecutivo__grafico-badge informe-ejecutivo__grafico-badge--pendiente">
            Coincidencia pendiente
          </span>
        )}
      </div>
      <AvisoCurva datos={datos} />
      <div className="informe-ejecutivo__grafico-leyenda">
        <span><i className="informe-ejecutivo__muestra informe-ejecutivo__muestra--ideal" aria-hidden /> Perfil ideal</span>
        <span><i className="informe-ejecutivo__muestra informe-ejecutivo__muestra--real" aria-hidden /> Perfil real</span>
        <span className="informe-ejecutivo__leyenda-media">Eje horizontal: estenes 0–10 · sombreado = promedio 4–7</span>
      </div>
      <div className="informe-ejecutivo__grafico-scroll">
        <svg
          className="informe-ejecutivo__svg informe-ejecutivo__svg--horizontal"
          viewBox={`0 0 ${ancho} ${alto}`}
          preserveAspectRatio="xMidYMid meet"
          role="img"
          aria-label="Perfil 16PF por factor, escala 0 a 10"
        >
          {xMedia4 != null && xMedia7 != null && (
            <rect
              x={xMedia4}
              y={yMediaAlto}
              width={xMedia7 - xMedia4}
              height={yMediaBajo - yMediaAlto}
              className="informe-ejecutivo__zona-media"
            />
          )}
          {rejilla.map((marca) => {
            const x = xChart(marca)
            return (
              <g key={marca}>
                <line x1={x} y1={margenArriba - 4} x2={x} y2={margenArriba + datos.length * altoFila} className="informe-ejecutivo__rejilla" />
                <text x={x} y={margenArriba - 8} textAnchor="middle" className="informe-ejecutivo__eje-y">
                  {marca}
                </text>
              </g>
            )
          })}
          <line
            x1={chartLeft}
            y1={margenArriba + datos.length * altoFila}
            x2={chartRight}
            y2={margenArriba + datos.length * altoFila}
            className="informe-ejecutivo__eje-baseline"
          />
          {ideal && <polyline points={ideal} className="informe-ejecutivo__curva informe-ejecutivo__curva--ideal" />}
          {real && <polyline points={real} className="informe-ejecutivo__curva informe-ejecutivo__curva--real" />}
          {marcasSerie('esten_ideal', 'ideal')}
          {marcasSerie('esten_real', 'real')}
          {datos.map((fila, indice) => (
            <text
              key={fila.codigo ?? indice}
              x={anchoEtiquetas - 10}
              y={yFila(indice) + 4}
              className="informe-ejecutivo__eje-factor"
              textAnchor="end"
            >
              {fila.codigo ? `${fila.codigo} · ${nombreFactor16Pf(fila)}` : nombreFactor16Pf(fila)}
            </text>
          ))}
        </svg>
      </div>
    </figure>
  )
}

function AvisoCurva({ datos }) {
  const valoresIdeales = datos.map((f) => f.esten_ideal).filter((v) => v != null)
  const valoresReales = datos.map((f) => f.esten_real).filter((v) => v != null)
  const curvaPlana =
    valoresIdeales.length > 1
    && valoresReales.length > 1
    && new Set(valoresIdeales.map((v) => Number(v).toFixed(1))).size <= 2
    && new Set(valoresReales.map((v) => Number(v).toFixed(1))).size <= 2

  if (!curvaPlana) return null

  return (
    <p className="informe-ejecutivo__aviso-curva" role="note">
      Las curvas casi no varían entre factores: revisá que el candidato haya rendido el 16PF completo y que el perfil
      ideal del puesto no sea el mismo en todos los factores.
    </p>
  )
}

export default function GraficoLineas16Pf({
  filas,
  aproximacion = null,
  personalidadCompleta = false,
  etiquetasNombres = false,
  compacto = false,
  layoutHorizontal = true,
}) {
  const datos = filas.filter((fila) => fila.esten_real != null || fila.esten_ideal != null)
  if (!datos.length) {
    return <p className="informe-ejecutivo__sin-grafico">Sin datos de personalidad para el gráfico.</p>
  }

  if (etiquetasNombres && layoutHorizontal) {
    return (
      <GraficoHorizontal
        datos={datos}
        compacto={compacto}
        aproximacion={aproximacion}
        personalidadCompleta={personalidadCompleta}
      />
    )
  }

  const pasoMin = etiquetasNombres ? 64 : 46
  const ancho = compacto
    ? Math.min(720, Math.max(640, datos.length * pasoMin + MARGEN.izquierda + MARGEN.derecha))
    : Math.max(760, datos.length * pasoMin + MARGEN.izquierda + MARGEN.derecha)
  const margenAbajo = etiquetasNombres ? 92 : MARGEN.abajo
  const alto = (compacto ? ALTO_GRAFICO_COMPACTO : ALTO_GRAFICO) + (etiquetasNombres ? 54 : 0)
  const anchoUtil = ancho - MARGEN.izquierda - MARGEN.derecha
  const altoUtil = alto - MARGEN.arriba - margenAbajo
  const pasoX = datos.length > 1 ? anchoUtil / (datos.length - 1) : 0

  function coordenadaY(valor) {
    const v = valorEnEje(valor)
    if (v === null) return null
    return MARGEN.arriba + altoUtil - (v / 10) * altoUtil
  }

  function puntosSerie(clave) {
    return datos
      .map((fila, indice) => {
        const y = coordenadaY(fila[clave])
        if (y === null) return null
        const x = MARGEN.izquierda + pasoX * indice
        return `${x},${y}`
      })
      .filter(Boolean)
      .join(' ')
  }

  function marcasSerie(clave, clase) {
    return datos.map((fila, indice) => {
      const y = coordenadaY(fila[clave])
      if (y === null) return null
      const x = MARGEN.izquierda + pasoX * indice
      const valor = Number(fila[clave]).toFixed(1)
      const titulo = nombreFactor16Pf(fila)

      return (
        <circle
          key={`${clave}-${fila.codigo ?? indice}`}
          cx={x}
          cy={y}
          r={4}
          className={`informe-ejecutivo__punto informe-ejecutivo__punto--${clase}`}
        >
          <title>{`${titulo}: ${clave === 'esten_ideal' ? 'Ideal' : 'Real'} ${valor}`}</title>
        </circle>
      )
    })
  }

  const ideal = puntosSerie('esten_ideal')
  const real = puntosSerie('esten_real')
  const rejilla = [0, 2, 4, 6, 8, 10]
  const yMediaAlto = coordenadaY(7)
  const yMediaBajo = coordenadaY(4)

  return (
    <figure className="informe-ejecutivo__grafico" aria-labelledby="titulo-perfil-lineas-clasico">
      <div className="informe-ejecutivo__grafico-cabecera">
        <figcaption id="titulo-perfil-lineas-clasico" className="informe-ejecutivo__grafico-titulo">
          Perfil de personalidad
        </figcaption>
        {personalidadCompleta && aproximacion != null && (
          <span className="informe-ejecutivo__grafico-badge">Coincidencia {aproximacion}%</span>
        )}
        {!personalidadCompleta && (
          <span className="informe-ejecutivo__grafico-badge informe-ejecutivo__grafico-badge--pendiente">
            Coincidencia pendiente
          </span>
        )}
      </div>
      <AvisoCurva datos={datos} />
      <div className="informe-ejecutivo__grafico-leyenda">
        <span><i className="informe-ejecutivo__muestra informe-ejecutivo__muestra--ideal" aria-hidden /> Perfil ideal</span>
        <span><i className="informe-ejecutivo__muestra informe-ejecutivo__muestra--real" aria-hidden /> Perfil real</span>
        <span className="informe-ejecutivo__leyenda-media">Eje vertical: estenes 0–10 · sombreado = promedio 4–7</span>
      </div>
      <div className="informe-ejecutivo__grafico-scroll">
        <svg
          className={etiquetasNombres ? 'informe-ejecutivo__svg informe-ejecutivo__svg--nominal' : 'informe-ejecutivo__svg'}
          viewBox={`0 0 ${ancho} ${alto}`}
          width={etiquetasNombres ? ancho : undefined}
          height={etiquetasNombres ? alto : undefined}
          preserveAspectRatio="xMidYMid meet"
          role="img"
          aria-label="Gráfico de líneas del perfil 16PF, escala 0 a 10"
        >
          {yMediaAlto != null && yMediaBajo != null && (
            <rect
              x={MARGEN.izquierda}
              y={yMediaAlto}
              width={anchoUtil}
              height={yMediaBajo - yMediaAlto}
              className="informe-ejecutivo__zona-media"
            />
          )}
          {rejilla.map((marca) => {
            const y = coordenadaY(marca)
            return (
              <g key={marca}>
                <line x1={MARGEN.izquierda} y1={y} x2={ancho - MARGEN.derecha} y2={y} className="informe-ejecutivo__rejilla" />
                <text x={MARGEN.izquierda - 12} y={y + 4} textAnchor="end" className="informe-ejecutivo__eje-y">
                  {marca}
                </text>
              </g>
            )
          })}
          {ideal && <polyline points={ideal} className="informe-ejecutivo__curva informe-ejecutivo__curva--ideal" />}
          {real && <polyline points={real} className="informe-ejecutivo__curva informe-ejecutivo__curva--real" />}
          {marcasSerie('esten_ideal', 'ideal')}
          {marcasSerie('esten_real', 'real')}
          {datos.map((fila, indice) => {
            const x = MARGEN.izquierda + pasoX * indice
            const codigo = fila.codigo ?? String(indice + 1)
            const yEtiqueta = MARGEN.arriba + altoUtil + 16
            const rotulo = etiquetasNombres ? `${codigo} · ${nombreFactor16Pf(fila)}` : codigo
            return (
              <text
                key={fila.codigo ?? indice}
                x={x}
                y={yEtiqueta}
                textAnchor={etiquetasNombres ? 'end' : 'middle'}
                className="informe-ejecutivo__eje-x"
                transform={etiquetasNombres ? `rotate(-58 ${x} ${yEtiqueta})` : undefined}
              >
                {rotulo}
              </text>
            )
          })}
        </svg>
      </div>
    </figure>
  )
}