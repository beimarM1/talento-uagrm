import { useState } from 'react'
import { avanzarInforme, listarInformes } from '../../api/evaluador.js'
import { ErrorCarga, Esqueleto, Vacio } from '../../componentes/Estado.jsx'
import InformeCandidato from '../../componentes/InformeCandidato.jsx'
import ConfirmacionDialog from '../../componentes/ConfirmacionDialog.jsx'
import { useSesion } from '../../sesion/SesionContext.jsx'
import { tienePermiso } from '../../utilidades/roles.js'
import { useConsulta } from '../../utilidades/useConsulta.js'

const PASOS = {
  PENDIENTE: ['Generar', 'GENERADO', 'entrevista.calificar'],
  GENERADO: ['Marcar como revisado', 'REVISADO', 'entrevista.calificar'],
  REVISADO: ['Aprobar', 'APROBADO', 'solicitudes.gestionar'],
  APROBADO: ['Despachar', 'DESPACHADO', 'solicitudes.gestionar'],
}

export default function Informes() {
  const { usuario } = useSesion()
  const consulta = useConsulta(listarInformes)
  const [filtro, setFiltro] = useState('')
  const [seleccion, setSeleccion] = useState(null)
  const [confirmar, setConfirmar] = useState(false)
  const [guardando, setGuardando] = useState(false)
  const [error, setError] = useState('')
  const [aviso, setAviso] = useState('')
  const [observaciones, setObservaciones] = useState('')
  const filas = consulta.datos ?? []
  const visibles = filas.filter(fila => !filtro || fila.estado === filtro)
  const actual = filas.find(fila => fila.postulacion_id === seleccion)
  const [accion, destino, permiso] = PASOS[actual?.estado] ?? []

  function abrir(id) {
    setSeleccion(id)
    setObservaciones('')
    setError('')
    setAviso('')
  }

  function accionFila(fila) {
    const paso = PASOS[fila.estado]
    const autorizado = paso && tienePermiso(usuario, paso[2])
    if (fila.estado === 'PENDIENTE') {
      if (!fila.finalizada) return 'Evaluación pendiente'
      if (!autorizado) return 'Pendiente de generación'
    }
    const etiqueta = fila.estado === 'GENERADO' ? 'Revisar' : paso?.[0]
    return (
      <button type="button" className="boton boton--secundario boton--chico"
        onClick={() => abrir(fila.postulacion_id)}>
        {autorizado && fila.finalizada ? etiqueta : 'Ver informe e historial'}
      </button>
    )
  }

  async function ejecutar() {
    if (guardando || !actual || !destino) return
    setGuardando(true)
    try {
      await avanzarInforme(actual.postulacion_id, destino, observaciones.trim())
      abrir(null)
      setAviso(`Informe de ${actual.candidato} · ${destino}`)
      consulta.refrescar()
    } catch (e) {
      setError(e.message)
    } finally {
      setConfirmar(false)
      setGuardando(false)
    }
  }

  const controles = actual?.finalizada && accion && tienePermiso(usuario, permiso) && (
    <div className="no-print">
      <button type="button" className="boton boton--primario" onClick={() => setConfirmar(true)}>
        {accion}
      </button>
      {error && <p className="aviso aviso--error" role="alert">{error}</p>}
    </div>
  )

  return (
    <>
      <header className="no-print">
        <h1>Gestión de informes y despacho</h1>
        <p>Consulta la evaluación, revisa el informe y sigue la entrega a la empresa.</p>
        <label>Estado del informe{' '}
          <select value={filtro} onChange={e => { setFiltro(e.target.value); abrir(null) }}>
            <option value="">Todos</option>
            {[...Object.keys(PASOS), 'DESPACHADO', 'RECIBIDO'].map(estado =>
              <option key={estado}>{estado}</option>)}
          </select>
        </label>{' '}
        <button type="button" className="boton boton--secundario" disabled={consulta.cargando}
          onClick={() => { abrir(null); consulta.refrescar() }}>Actualizar</button>
        {aviso && <p role="status">{aviso}</p>}
      </header>
      {consulta.error ? <ErrorCarga error={consulta.error} onReintentar={consulta.reintentar} />
        : consulta.cargando ? <Esqueleto cantidad={2} />
          : actual ? (
            <section key={seleccion} className="tarjeta">
              <div className="no-print">
                <button type="button" className="boton boton--secundario" onClick={() => abrir(null)}>← Volver al listado</button>
                <h2>{actual.candidato} · {actual.estado}</h2>
                <p>{actual.empresa} · {actual.cargo}</p>
                {actual.historial.length > 0 && <h3>Historial de entrega</h3>}
                <ol>
                  {actual.historial.map(evento => (
                    <li key={evento.estado}>
                      <strong>{evento.estado}</strong> · {new Date(evento.fecha).toLocaleString('es-BO')} · {evento.responsable}
                      {evento.estado === 'DESPACHADO' && <> → {evento.destinatario}</>}
                      {evento.observaciones && <p>{evento.observaciones}</p>}
                    </li>
                  ))}
                </ol>
                {!actual.finalizada && <p>Evaluación pendiente o retirada. Entrega bloqueada.</p>}
              </div>
              {actual.estado === 'PENDIENTE' ? controles : (
                <InformeCandidato postulacionId={seleccion} acciones={() => controles} />
              )}
            </section>
          ) : !visibles.length ? <Vacio titulo="No hay informes para este filtro" /> : (
            <div className="tabla-envoltura" style={{ marginTop: '1rem' }}>
              <table className="tabla">
                <thead><tr><th>Candidato</th><th>Empresa</th><th>Cargo</th><th>Estado</th><th>Acciones</th></tr></thead>
                <tbody>
                  {visibles.map(fila => (
                    <tr key={fila.postulacion_id}>
                      <td>{fila.candidato}</td><td>{fila.empresa}</td><td>{fila.cargo}</td>
                      <td>{fila.estado}</td>
                      <td>{accionFila(fila)}</td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          )}
      <ConfirmacionDialog abierto={confirmar} titulo={`¿${accion} el informe de ${actual?.candidato}?`}
        etiquetaConfirmar={accion} confirmando={guardando} onConfirmar={ejecutar}
        onCancelar={() => !guardando && setConfirmar(false)}>
        {destino === 'DESPACHADO' && <p>{actual?.empresa} podrá consultar e imprimir este informe en su panel.</p>}
        <label>Observaciones internas (opcional)
          <textarea rows={3} maxLength={1000} value={observaciones} onChange={e => setObservaciones(e.target.value)} />
        </label>
      </ConfirmacionDialog>
    </>
  )
}
