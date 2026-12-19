import { Fragment, useEffect, useState } from 'react'
import { obtenerResultadoFinal } from '../api/egresado.js'
import { adjudicarSeleccionProceso, obtenerRankingProceso } from '../api/evaluador.js'
import { formatearPuntaje } from '../utilidades/formato.js'
import ConfirmacionDialog from './ConfirmacionDialog.jsx'

export default function ModalCuadroHonor({
  procesoId,
  postulacionId,
  puedeVerRankingCompleto,
  alCerrar,
  alAdjudicar,
  puedeAdjudicar,
}) {
  const [cargando, setCargando] = useState(true)
  const [guardando, setGuardando] = useState(false)
  const [error, setError] = useState(null)
  const [datosRanking, setDatosRanking] = useState(null)
  const [resultadoPropio, setResultadoPropio] = useState(null)
  const [expandidoId, setExpandidoId] = useState(null)
  const [confirmarAdjudicacion, setConfirmarAdjudicacion] = useState(false)

  useEffect(() => {
    let activo = true
    async function cargar() {
      try {
        if (puedeVerRankingCompleto) {
          if (!procesoId) {
            throw new Error('No se encontró el proceso de esta convocatoria.')
          }
          const data = await obtenerRankingProceso(procesoId)
          if (!activo) return
          setDatosRanking(data)
          return
        }

        if (!postulacionId) {
          throw new Error('No se pudo identificar tu postulación.')
        }
        const propio = await obtenerResultadoFinal(postulacionId)
        if (!activo) return
        setResultadoPropio(propio)
      } catch (err) {
        if (!activo) return
        setError(err.mensaje || err.message || 'Error al cargar el cuadro de honor.')
      } finally {
        if (activo) setCargando(false)
      }
    }

    cargar()

    return () => {
      activo = false
    }
  }, [procesoId, postulacionId, puedeVerRankingCompleto])

  const ejecutarAdjudicacion = async () => {
    if (!puedeAdjudicar || guardando || !datosRanking || datosRanking.publicado || datosRanking.bloqueo) return
    if (!procesoId) {
      setError('No se encontró el proceso de esta convocatoria.')
      return
    }
    try {
      setGuardando(true)
      setError(null)
      await adjudicarSeleccionProceso(procesoId, {
        postulaciones_adjudicadas: datosRanking.candidatos.filter(c => c.es_top).map(c => c.postulacion_id),
      })
      alAdjudicar?.()
      setDatosRanking(null)
      setCargando(true)
      try {
        setDatosRanking(await obtenerRankingProceso(procesoId))
      } catch {
        setError('Se publicó el ranking. Vuelve a abrirlo para consultar los resultados oficiales.')
      } finally {
        setCargando(false)
      }
    } catch (err) {
      setError(err.mensaje || err.message || 'Error al adjudicar las plazas.')
    } finally {
      setConfirmarAdjudicacion(false)
      setGuardando(false)
    }
  }

  return (
    <div
      role="dialog"
      aria-modal="true"
      aria-labelledby="titulo-modal-ranking"
      style={{
        position: 'fixed',
        inset: 0,
        backgroundColor: 'rgba(15, 23, 42, 0.65)',
        backdropFilter: 'blur(4px)',
        zIndex: 9999,
        display: 'flex',
        alignItems: 'center',
        justifyContent: 'center',
        padding: '1.5rem',
      }}
    >
      <div
        className="tarjeta"
        style={{
          width: '100%',
          maxWidth: '1150px',
          minWidth: 0,
          maxHeight: '90vh',
          overflowY: 'auto',
          backgroundColor: 'var(--superficie)',
          borderRadius: '16px',
          padding: '2rem',
          boxShadow: '0 20px 25px -5px rgba(0, 0, 0, 0.2)',
        }}
      >
        <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'flex-start', marginBottom: '1.25rem' }}>
          <div>
            <span className="insignia insignia--primario" style={{ marginBottom: '0.4rem', display: 'inline-block' }}>
              Selección final y adjudicación
            </span>
            <h2 id="titulo-modal-ranking" style={{ fontSize: '1.4rem', margin: '0.2rem 0', color: 'var(--texto, #0f172a)' }}>
              {puedeVerRankingCompleto ? 'Cuadro de honor y matriz comparativa' : 'Mi resultado final'}
            </h2>
            <p style={{ margin: 0, fontSize: '0.88rem', color: 'var(--texto-suave, #64748b)' }}>
              {datosRanking?.proceso?.nombre}
            </p>
          </div>
          <button
            type="button"
            aria-label="Cerrar"
            disabled={guardando}
            onClick={alCerrar}
            style={{
              background: 'none',
              border: 'none',
              fontSize: '1.5rem',
              lineHeight: 1,
              cursor: 'pointer',
              color: 'var(--texto-suave)',
            }}
          >
            ×
          </button>
        </div>

        {error && (
          <div
            style={{
              padding: '0.75rem 1rem',
              backgroundColor: 'var(--error-suave)',
              color: 'var(--error)',
              borderRadius: '8px',
              marginBottom: '1rem',
              fontSize: '0.88rem',
            }}
          >
            {error}
          </div>
        )}

        {cargando ? (
          <div style={{ textAlign: 'center', padding: '3rem 1rem', color: 'var(--texto-suave)' }}>
            {puedeVerRankingCompleto
              ? 'Calculando cuadro de honor y ponderaciones finales…'
              : 'Cargando tu resultado en la selección final…'}
          </div>
        ) : !puedeVerRankingCompleto ? (
          resultadoPropio?.visible ? (
            <dl className="datos datos--columnas">
              <div><dt>Postulación</dt><dd>{resultadoPropio.codigo}</dd></div>
              <div><dt>Puntaje ponderado</dt><dd>{formatearPuntaje(resultadoPropio.puntaje_total)} / 100</dd></div>
              <div><dt>Posición</dt><dd>{resultadoPropio.posicion}.º puesto</dd></div>
              <div><dt>Resultado</dt><dd>{resultadoPropio.es_adjudicado ? 'Plaza adjudicada' : 'En reserva'}</dd></div>
            </dl>
          ) : resultadoPropio && <p>Tu resultado aún no se ha publicado.</p>
        ) : datosRanking && (
          <>
            <p>
              <strong>{datosRanking.publicado ? 'Resultado oficial publicado' : 'Ranking provisional'}</strong>
              {' · '}{datosRanking.vacantes} plazas
            </p>
            {datosRanking.bloqueo && <p role="status">{datosRanking.bloqueo}</p>}
            {datosRanking.candidatos.length > 0 && (
              <div className="tabla-envoltura">
                <table className="tabla">
                  <caption>Puntajes sobre 100. {datosRanking.candidatos[0].desglose.length ? 'En caso de empate se prioriza el menor ID de postulación.' : 'Este ranking histórico no tiene desglose guardado.'}</caption>
                  <thead>
                    <tr>
                      <th scope="col">Pos.</th>
                      <th scope="col">Candidato</th>
                      {datosRanking.candidatos[0].desglose.map((prueba, i, pruebas) => (
                        <th scope="col" key={prueba.proceso_prueba_id} className="numero">
                          {prueba.nombre}
                          {pruebas.filter(p => p.nombre === prueba.nombre).length > 1 && ' (col. ' + (i + 1) + ')'}
                          <span className="tabla__secundario">{formatearPuntaje(prueba.peso)} %</span>
                        </th>
                      ))}
                      <th scope="col" className="numero">Total</th>
                      <th scope="col">Resultado</th>
                    </tr>
                  </thead>
                  <tbody>
                    {datosRanking.candidatos.map(c => {
                      const abierto = expandidoId === c.postulacion_id
                      return (
                        <Fragment key={c.postulacion_id}>
                          <tr style={c.es_top ? { background: 'var(--destacado-suave)' } : undefined}>
                            <td>{c.posicion ?? '—'}</td>
                            <th scope="row">
                              {c.postulante.nombre_completo}
                              <span className="tabla__secundario">{c.codigo_postulacion}</span>
                              {c.desglose.length > 0 && (
                                <button type="button" className="boton boton--secundario" aria-expanded={abierto}
                                  onClick={() => setExpandidoId(abierto ? null : c.postulacion_id)}>
                                  {abierto ? 'Ocultar desglose' : 'Ver desglose'}
                                </button>
                              )}
                            </th>
                            {c.desglose.map(d => (
                              <td key={d.proceso_prueba_id} className="numero">
                                {d.puntaje_normalizado == null ? 'Pendiente' : formatearPuntaje(d.puntaje_normalizado)}
                              </td>
                            ))}
                            <td className="numero"><strong>{c.puntaje_total == null ? '—' : formatearPuntaje(c.puntaje_total)}</strong></td>
                            <td>{c.resultado}</td>
                          </tr>
                          {abierto && (
                            <tr>
                              <td colSpan={c.desglose.length + 4}>
                                {c.desglose.map(d => (
                                  <div key={d.proceso_prueba_id}>
                                    {d.nombre} · {d.aporte_ponderado == null ? 'Pendiente' :
                                      <> {formatearPuntaje(d.puntaje_normalizado)} × {d.peso} % = <strong>{formatearPuntaje(d.aporte_ponderado)} puntos</strong></>}
                                  </div>
                                ))}
                              </td>
                            </tr>
                          )}
                        </Fragment>
                      )
                    })}
                  </tbody>
                </table>
              </div>
            )}
            {puedeAdjudicar && !datosRanking.publicado && (
              <button type="button" className="boton boton--primario" style={{ marginTop: '1rem' }}
                disabled={guardando || Boolean(datosRanking.bloqueo)} onClick={() => setConfirmarAdjudicacion(true)}>
                {guardando ? 'Adjudicando…' : 'Adjudicar y publicar'}
              </button>
            )}
          </>
        )}
      </div>

      <ConfirmacionDialog
        abierto={confirmarAdjudicacion}
        titulo="¿Adjudicar y publicar la selección?"
        etiquetaCancelar="Cancelar"
        etiquetaConfirmar="Adjudicar y publicar"
        confirmando={guardando}
        estiloCapa={{ zIndex: 10001 }}
        onCancelar={() => !guardando && setConfirmarAdjudicacion(false)}
        onConfirmar={ejecutarAdjudicacion}
      >
        <p>
          Se consolidará el proceso, se aprobará a los seleccionados del cuadro de honor y el ranking quedará
          publicado como oficial. Esta acción no se puede deshacer desde el panel.
        </p>
      </ConfirmacionDialog>
    </div>
  )
}
