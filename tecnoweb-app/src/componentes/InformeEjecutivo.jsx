import { useRef, useState } from 'react'
import GraficoFormularioBlandas from './GraficoFormularioBlandas.jsx'
import GraficoLineas16Pf from './GraficoLineas16Pf.jsx'
import ResultadosPruebasInforme from './ResultadosPruebasInforme.jsx'
import { descargarInformePdf } from '../utilidades/descargarInformePdf.js'
import { etiquetaFilaInforme } from '../utilidades/etiquetaInforme.js'
import { faltantesCalificacionTabla } from '../utilidades/faltantesInforme.js'
import { mostrarCargo } from '../utilidades/empresaPresentacion.js'

function texto(valor) {
  if (valor === null || valor === undefined) return '—'
  return Number(valor).toLocaleString('es-BO', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
}

function valorNota(valor, pendiente) {
  if (pendiente) return 'Pendiente'
  if (valor === null || valor === undefined) return '—'
  return `${valor}%`
}

export default function InformeEjecutivo({
  ejecutivo,
  perfilPersonalidad,
  compatibilidad,
  aproximacionPersonalidad,
  completitud,
  formularioBlandas = null,
  pruebasRendidas = null,
  modoAnonimo = false,
}) {
  const hojaRef = useRef(null)
  const [descargando, setDescargando] = useState(false)
  const [errorPdf, setErrorPdf] = useState('')

  if (!ejecutivo) return null

  const { ficha, tabla_ponderada: tabla, totales } = ejecutivo
  const mostrarFoto = Boolean(ficha?.foto_url) && !modoAnonimo
  const faltantes = faltantesCalificacionTabla(tabla)
  const puntajeProvisional = faltantes.length > 0

  async function descargarPdf() {
    if (descargando) return
    setDescargando(true)
    setErrorPdf('')
    try {
      await descargarInformePdf(hojaRef.current, ficha?.codigo)
    } catch {
      setErrorPdf('No se pudo generar el PDF del informe. Inténtalo de nuevo.')
    } finally {
      setDescargando(false)
    }
  }

  return (
    <article ref={hojaRef} className="informe-ejecutivo" aria-labelledby="titulo-evaluacion-candidato">
      <div className="informe-ejecutivo__acciones no-print">
        <button
          type="button"
          className="boton boton--secundario boton--chico"
          onClick={descargarPdf}
          disabled={descargando}
        >
          {descargando ? 'Preparando PDF…' : 'Descargar PDF'}
        </button>
        {errorPdf && <p className="informe-ejecutivo__error-pdf" role="alert">{errorPdf}</p>}
      </div>

      <header className="informe-ejecutivo__cabecera">
        <div>
          <h2 id="titulo-evaluacion-candidato">Evaluación del candidato</h2>
          <p className="informe-ejecutivo__subtitulo">
            Código <strong>{ficha?.codigo ?? '—'}</strong>
          </p>
        </div>
      </header>

      <div className="informe-ejecutivo__portada">
        <table className="informe-ejecutivo__datos">
          <tbody>
            <tr>
              <th scope="row">{modoAnonimo ? 'Postulante' : 'Nombre'}</th>
              <td colSpan={3}>
                {modoAnonimo ? `${ficha?.codigo ?? '—'} (identidad reservada)` : (ficha?.nombre || '—')}
              </td>
            </tr>
            <tr>
              <th scope="row">Cargo</th>
              <td colSpan={3}>{ficha?.cargo ? (modoAnonimo ? ficha.cargo : mostrarCargo(ficha.cargo)) : '—'}</td>
            </tr>
            {(ficha?.carrera || ficha?.facultad) && (
              <tr>
                <th scope="row">Carrera</th>
                <td colSpan={3}>
                  {[ficha.carrera, ficha.facultad].filter(Boolean).join(' · ')}
                </td>
              </tr>
            )}
            {!modoAnonimo && ficha?.edad != null && (
              <tr>
                <th scope="row">Edad</th>
                <td>{ficha.edad} años</td>
                <th scope="row">Código</th>
                <td><code>{ficha?.codigo ?? '—'}</code></td>
              </tr>
            )}
          </tbody>
        </table>
        <div className="informe-ejecutivo__foto">
          {mostrarFoto ? (
            <img className="informe-ejecutivo__foto-img" src={ficha.foto_url} alt="" />
          ) : (
            <span>Sin fotografía</span>
          )}
        </div>
      </div>

      {completitud?.mensaje && (
        <p className="informe-ejecutivo__aviso-curva" role="status">
          {completitud.mensaje}
          {completitud.preguntas_16pf_respondidas != null && completitud.preguntas_16pf_esperadas != null && (
            <>
              {' '}
              (16PF: {completitud.preguntas_16pf_respondidas} / {completitud.preguntas_16pf_esperadas} preguntas)
            </>
          )}
        </p>
      )}

      {(tabla?.length ?? 0) > 0 && (
        <div className="informe-ejecutivo__tabla-wrap">
          <table className="informe-ejecutivo__tabla">
            <thead>
              <tr>
                <th scope="col">Evaluación</th>
                <th scope="col">Coeficiente</th>
                <th scope="col">
                  Puntaje bruto
                  <span className="informe-ejecutivo__th-sub">0–100</span>
                </th>
                <th scope="col">Puntaje</th>
              </tr>
            </thead>
            <tbody>
              {tabla.map((fila) => {
                const pts = fila.entrevista_puntos
                const tituloBruto =
                  pts?.obtenido != null && pts?.maximo != null
                    ? `Entrevista: ${texto(pts.obtenido)} / ${texto(pts.maximo)} pts → ${texto(fila.puntaje_bruto)} en escala 0–100`
                    : undefined

                return (
                  <tr key={fila.codigo ?? fila.etiqueta}>
                    <th scope="row">{etiquetaFilaInforme(fila)}</th>
                    <td>{texto(fila.coeficiente)}</td>
                    <td title={tituloBruto}>{fila.puntaje_bruto == null ? '—' : texto(fila.puntaje_bruto)}</td>
                    <td className="informe-ejecutivo__celda-aporte">
                      {fila.puntaje_ponderado == null ? '—' : <strong>{texto(fila.puntaje_ponderado)}</strong>}
                    </td>
                  </tr>
                )
              })}
            </tbody>
            <tfoot>
              <tr className="informe-ejecutivo__fila-total">
                <th scope="row">{puntajeProvisional ? 'Puntaje provisional' : 'Puntaje total'}</th>
                <td colSpan={2} />
                <td className="informe-ejecutivo__celda-aporte">
                  <strong>{texto(totales?.puntaje_total)}</strong>
                </td>
              </tr>
            </tfoot>
          </table>
          {puntajeProvisional ? (
            <p className="informe-ejecutivo__aviso-provisional" role="status">
              Todavía faltan calificaciones: <strong>{faltantes.join(', ')}</strong>. El número de arriba puede cambiar
              cuando estén completas.
            </p>
          ) : null}
          <p className="informe-ejecutivo__nota-tabla">
            Cada <strong>puntaje</strong> = puntaje bruto × coeficiente. El total usa solo las pruebas ya calificadas;
            puede no coincidir con la suma de la columna si hay filas pendientes.
          </p>
        </div>
      )}

      <ResultadosPruebasInforme pruebas={pruebasRendidas} />

      <GraficoLineas16Pf
        filas={perfilPersonalidad ?? []}
        aproximacion={aproximacionPersonalidad}
        personalidadCompleta={Boolean(completitud?.personalidad_16pf_completa)}
        etiquetasNombres
        layoutHorizontal
      />

      {formularioBlandas?.items?.length ? (
        <GraficoFormularioBlandas formulario={formularioBlandas} />
      ) : completitud?.habilidades_blandas_completa ? (
        <p className="informe-ejecutivo__nota-tabla">
          Las habilidades blandas de este expediente están en Pruebas realizadas, por dimensiones.
          El formulario de 1 a 5 aparece cuando cada respuesta quedó registrada.
        </p>
      ) : null}

      <aside className="informe-ejecutivo__nota-secundaria" aria-labelledby="nota-metricas-informe">
        <h3 id="nota-metricas-informe" className="informe-ejecutivo__nota-secundaria-titulo">
          Nota sobre otras métricas
        </h3>
        <p>
          <strong>Compatibilidad ({valorNota(compatibilidad, compatibilidad == null)}):</strong> promedio de varios
          indicadores (coincidencia 16PF, habilidades blandas si aplica, y porcentajes de inteligencia, pruebas
          específicas y entrevista cuando están completos). No es el puntaje total de la tabla.
        </p>
        <p>
          <strong>
            Coincidencia 16PF (
            {valorNota(aproximacionPersonalidad, !completitud?.personalidad_16pf_completa)}
            ):
          </strong>{' '}
          qué tan cerca está el perfil ideal del puesto del 16PF del candidato (16 factores, escala 1–10). 100 % =
          coincidencia perfecta en todos los factores.
        </p>
      </aside>
    </article>
  )
}