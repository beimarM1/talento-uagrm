import { useState } from 'react'
import { Link, useParams } from 'react-router'
import { confirmarRecepcionInforme, obtenerInformeEmpresa } from '../api/empresa.js'
import InformeCandidato from '../componentes/InformeCandidato.jsx'

function Recepcion({ informe }) {
  const [recibido, setRecibido] = useState(informe.estado_informe === 'RECIBIDO')
  const [guardando, setGuardando] = useState(false)
  const [error, setError] = useState('')

  async function confirmar() {
    setGuardando(true)
    setError('')
    try {
      await confirmarRecepcionInforme(informe.postulacion_id)
      setRecibido(true)
    } catch (e) {
      setError(e.message)
    } finally {
      setGuardando(false)
    }
  }

  return (
    <div className="no-print">
      {recibido ? <p role="status">Recepción confirmada.</p> : (
        <button type="button" className="boton boton--primario" disabled={guardando} onClick={confirmar}>
          {guardando ? 'Confirmando…' : 'Confirmar recepción'}
        </button>
      )}
      {error && <p role="alert">{error}</p>}
    </div>
  )
}

export default function InformeEmpresa() {
  const { id } = useParams()
  return (
    <div className="contenedor contenedor--informe seccion">
      <Link className="no-print" to="/empresa">← Volver a mis solicitudes</Link>
      <InformeCandidato key={id} postulacionId={id} consultar={obtenerInformeEmpresa} contextoEmpresa
        acciones={informe => <Recepcion informe={informe} />} />
    </div>
  )
}
