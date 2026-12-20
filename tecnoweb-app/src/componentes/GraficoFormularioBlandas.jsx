import { useLayoutEffect, useRef, useState } from 'react'

const COL_MAX = 56
const COL_MIN = 32
const FILA = 36
const ESCALA_MAX = COL_MAX * 5
const ESCALA_MIN = COL_MIN * 5

function medirAnchoEscala(marco, lista) {
  const spans = [...lista.querySelectorAll('span')]
  const fila = lista.querySelector('li')
  const estilo = fila ? getComputedStyle(fila) : null
  const relleno = estilo ? parseFloat(estilo.paddingLeft) + parseFloat(estilo.paddingRight) : 20
  const texto = Math.ceil(Math.max(0, ...spans.map((nodo) => nodo.scrollWidth)) + relleno)
  const disponible = marco.parentElement?.clientWidth ?? marco.clientWidth

  if (disponible >= texto + ESCALA_MAX) return ESCALA_MAX
  if (disponible >= texto + ESCALA_MIN) return Math.floor(disponible - texto)
  return ESCALA_MAX
}

export default function GraficoFormularioBlandas({ formulario }) {
  const items = formulario?.items ?? []
  const marcoRef = useRef(null)
  const itemsRef = useRef(null)
  const [ancho, setAncho] = useState(ESCALA_MAX)
  const col = ancho / 5

  useLayoutEffect(() => {
    const marco = marcoRef.current
    const lista = itemsRef.current
    if (!marco || !lista || !items.length) return undefined

    const actualizar = () => {
      const siguiente = medirAnchoEscala(marco, lista)
      setAncho((actual) => (actual === siguiente ? actual : siguiente))
    }

    actualizar()
    const observer = new ResizeObserver(actualizar)
    observer.observe(marco.parentElement ?? marco)
    return () => observer.disconnect()
  }, [formulario])

  if (!items.length) return null

  const alto = items.length * FILA
  const puntos = items
    .map((item, indice) => {
      if (item.puntaje == null) return null
      const x = (Number(item.puntaje) - 0.5) * col
      const y = indice * FILA + FILA / 2
      return `${x},${y}`
    })
    .filter(Boolean)
    .join(' ')

  return (
    <section className="blandas-informe" aria-label="Formulario de habilidades blandas">
      <h3 className="blandas-informe__titulo">Formulario de evaluación de habilidades blandas</h3>
      <p className="blandas-informe__resumen">
        {formulario.instrumento}
        {formulario.promedio != null && (
          <>
            {' '}
            · Puntaje promedio global: <strong>{formulario.promedio} / 5.0</strong>
            {formulario.porcentaje != null && ` (${formulario.porcentaje}% de la escala)`}
          </>
        )}
      </p>
      <div className="blandas-informe__marco" ref={marcoRef}>
        <div className="blandas-informe__tabla" style={{ '--blandas-escala': `${ancho}px` }}>
          <div className="blandas-informe__cabecera">
            <span>Mi comportamiento real y capacidad actual</span>
            <span className="blandas-informe__escala-titulo">Escala de calificación</span>
          </div>
          <div className="blandas-informe__numeros" style={{ width: ancho }}>
            {[1, 2, 3, 4, 5].map((numero) => (
              <span key={numero} style={{ width: col }}>
                {numero}
              </span>
            ))}
          </div>
          <ol className="blandas-informe__items" ref={itemsRef}>
            {items.map((item) => (
              <li key={item.numero} style={{ height: FILA }}>
                <span>
                  {item.numero}. {item.texto}
                </span>
              </li>
            ))}
          </ol>
          <div className="blandas-informe__escala" style={{ width: ancho, height: alto }}>
            <svg
              className="blandas-informe__trazo"
              viewBox={`0 0 ${ancho} ${alto}`}
              width={ancho}
              height={alto}
              role="img"
              aria-label="Respuestas del formulario en escala del 1 al 5"
            >
              {puntos && <polyline points={puntos} className="blandas-informe__linea" />}
              {items.map((item, indice) => {
                if (item.puntaje == null) return null
                const cx = (Number(item.puntaje) - 0.5) * col
                const cy = indice * FILA + FILA / 2
                return (
                  <circle key={item.numero} cx={cx} cy={cy} r="5.5" className="blandas-informe__punto">
                    <title>{`${item.numero}. ${item.puntaje} de 5`}</title>
                  </circle>
                )
              })}
            </svg>
          </div>
        </div>
      </div>
    </section>
  )
}
