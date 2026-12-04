import { useMemo, useState } from 'react'
import { Link, useSearchParams } from 'react-router'
import { Search } from 'lucide-react'
import { obtenerTodasPostulaciones } from '../../api/evaluador.js'
import { ErrorCarga, Esqueleto, Vacio } from '../../componentes/Estado.jsx'
import { FILTROS_SITUACION, situacionExpediente } from '../../utilidades/expedienteEvaluador.js'
import { useConsulta } from '../../utilidades/useConsulta.js'

const ETIQUETA_ETAPA_ESTADO = {
  PENDIENTE: 'Pendiente',
  EN_CURSO: 'En curso',
  EN_REVISION: 'En revisión',
  APROBADA: 'Aprobada',
  REPROBADA: 'Reprobada',
  BLOQUEADA: 'Bloqueada',
  OMITIDA: 'Omitida',
}

function pestanaActiva(origenActual, valor) {
  return origenActual === valor ? 'panel__pestaña panel__pestaña--activa' : 'panel__pestaña'
}

function textoEtapaActual(etapa) {
  if (!etapa?.nombre) return '—'
  const orden = etapa.orden != null ? `Etapa ${etapa.orden}: ` : ''
  const estado = ETIQUETA_ETAPA_ESTADO[etapa.estado] ?? etapa.estado ?? '—'
  return `${orden}${etapa.nombre} · ${estado}`
}

/** Acciones del evaluador pendientes (CV, entrevista, revisión documental). */
function puedeEvaluarPostulacion(postulacion) {
  if (['APROBADA', 'NO_APROBADA', 'RETIRADA'].includes(postulacion.estado)) return false
  const etapa = postulacion.etapa_actual
  if (!etapa?.codigo) return false
  if (etapa.estado === 'EN_REVISION') return true
  if (etapa.codigo === 'ANALISIS_CV' && ['PENDIENTE', 'EN_CURSO'].includes(etapa.estado)) return true
  if (etapa.codigo === 'ENTREVISTA' && ['PENDIENTE', 'EN_CURSO'].includes(etapa.estado)) return true
  return false
}

function textoBusquedaPostulacion(p) {
  const s = situacionExpediente(p)
  return [
    p.codigo,
    p.postulante?.nombre_completo,
    p.postulante?.ci,
    p.postulante?.correo,
    p.carrera,
    p.empresa,
    p.vacante,
    p.proceso_codigo,
    s.etiqueta,
    s.detalle,
    p.etapa_actual?.nombre,
  ].filter(Boolean).join(' ')
}

export default function Postulaciones() {
  const [parametros, setParametros] = useSearchParams()
  const [filtroSituacion, setFiltroSituacion] = useState('')
  const [consultaBuscar, setConsultaBuscar] = useState('')
  const procesoId = parametros.get('proceso')
  const vistaEmpresa = Boolean(procesoId) || parametros.get('origen') === 'empresa'
  const origen = vistaEmpresa ? 'empresa' : 'talento'

  const filtrosApi = procesoId ? { proceso_id: procesoId } : { origen }
  const { datos: postulaciones, cargando, error, reintentar } = useConsulta(obtenerTodasPostulaciones, filtrosApi)

  const filas = useMemo(() => {
    const lista = postulaciones ?? []
    if (!filtroSituacion) return lista
    return lista.filter((p) => (p.resumen?.situacion ?? 'sin_pruebas') === filtroSituacion)
  }, [postulaciones, filtroSituacion])

  const texto = consultaBuscar.trim().toLocaleLowerCase('es')
  const visibles = texto
    ? filas.filter((p) => textoBusquedaPostulacion(p).toLocaleLowerCase('es').includes(texto))
    : filas

  function cambiarOrigen(siguiente) {
    const nuevos = new URLSearchParams()
    if (siguiente === 'empresa') {
      nuevos.set('origen', 'empresa')
    }
    setParametros(nuevos)
  }

  if (cargando) {
    return (
      <div style={{ padding: '1rem 0' }}>
        <h1 className="titulo-pagina">Postulaciones y evaluaciones</h1>
        <p className="panel__descripcion">Cargando expedientes de postulantes…</p>
        <Esqueleto cantidad={4} />
      </div>
    )
  }

  if (error) {
    return (
      <div style={{ padding: '1rem 0' }}>
        <h1 className="titulo-pagina">Postulaciones y evaluaciones</h1>
        <ErrorCarga error={error} onReintentar={reintentar} />
      </div>
    )
  }

  const codigoProceso = filas.find((postulacion) => postulacion.proceso_codigo)?.proceso_codigo
  const tituloContexto = vistaEmpresa
    ? (procesoId
      ? `Candidatos de la vacante ${codigoProceso ?? procesoId}`
      : 'Candidatos invitados por empresas')
    : 'Egresados en convocatorias universitarias'

  const descripcion = procesoId
    ? `${tituloContexto}. Calificá entrevistas y consultá resultados de esta vacante.`
  : tituloContexto

  const columnaTercera = vistaEmpresa
    ? ['contexto', 'Empresa y vacante']
    : ['carrera', 'Carrera y PPA']

  return (
    <div className="postulaciones-listado">
      <header className="postulaciones-listado__cabecera">
        <div>
          <h1 className="titulo-pagina">Postulaciones y evaluaciones</h1>
          <p className="panel__descripcion">{descripcion}</p>
        </div>

        <div className="postulaciones-listado__pestañas" role="tablist" aria-label="Origen de postulaciones">
          {!procesoId && (
            <>
              <button type="button" className={pestanaActiva(origen, 'talento')} onClick={() => cambiarOrigen('talento')}>
                Egresados
              </button>
              <button type="button" className={pestanaActiva(origen, 'empresa')} onClick={() => cambiarOrigen('empresa')}>
                Empresa
              </button>
            </>
          )}
          {procesoId && (
            <Link to="/panel/postulaciones?origen=empresa" className="boton boton--secundario boton--chico">
              Todas las vacantes de empresa
            </Link>
          )}
        </div>

        <div className="postulaciones-listado__barra">
          <label className="postulaciones-listado__buscar">
            <span className="visualmente-oculto">Buscar postulaciones</span>
            <Search size={18} aria-hidden="true" />
            <input
              type="search"
              value={consultaBuscar}
              placeholder="Buscar por nombre, CI o código"
              onChange={(evento) => setConsultaBuscar(evento.target.value)}
            />
          </label>
          <div className="postulaciones-listado__filtros" role="group" aria-label="Filtrar por avance">
            {FILTROS_SITUACION.map(({ valor, etiqueta }) => (
              <button
                key={valor || 'todos'}
                type="button"
                className={filtroSituacion === valor ? 'panel__pestaña panel__pestaña--activa' : 'panel__pestaña'}
                onClick={() => setFiltroSituacion(valor)}
              >
                {etiqueta}
              </button>
            ))}
          </div>
        </div>
      </header>

      {postulaciones && postulaciones.length === 0 && <Vacio titulo="No hay postulaciones" />}
      {postulaciones && postulaciones.length > 0 && visibles.length === 0 && (
        <Vacio titulo="No hay postulaciones que coincidan con la búsqueda o el filtro" />
      )}

      {visibles.length > 0 && (
        <div className="tabla-envoltura">
          <table className="tabla tabla--postulaciones">
            <thead>
              <tr>
                <th>Código</th>
                <th>Postulante</th>
                <th>{columnaTercera[1]}</th>
                <th>Avance</th>
                <th>Etapa actual</th>
                <th className="tabla__alinear-derecha">Acciones</th>
              </tr>
            </thead>
            <tbody>
              {visibles.map((p) => {
                const s = situacionExpediente(p)
                const evaluar = puedeEvaluarPostulacion(p)
                return (
                  <tr key={p.id}>
                    <td>
                      <strong className="postulaciones-listado__codigo">{p.codigo}</strong>
                    </td>
                    <td>
                      <div className="postulaciones-listado__nombre">{p.postulante?.nombre_completo || 'Postulante'}</div>
                      <div className="postulaciones-listado__meta">
                        CI: {p.postulante?.ci || 'N/A'} · {p.postulante?.correo}
                      </div>
                    </td>
                    <td>
                      {vistaEmpresa ? (
                        <>
                          <div className="postulaciones-listado__nombre">{p.vacante || 'Vacante'}</div>
                          <div className="postulaciones-listado__meta">
                            {p.empresa || 'Empresa'}{p.carrera ? ` · ${p.carrera}` : ''}
                          </div>
                        </>
                      ) : (
                        <>
                          <div>{p.carrera || '—'}</div>
                          <div className="postulaciones-listado__meta">
                            PPA: <strong>{p.ppa ?? '—'}</strong>
                            {p.ppa != null ? ' / 100' : ''}
                            {p.gestion ? ` · Gestión ${p.gestion}` : ''}
                          </div>
                        </>
                      )}
                    </td>
                    <td>
                      <span className={`insignia ${s.clase}`}>{s.etiqueta}</span>
                      {s.detalle && (
                        <p className="postulaciones-listado__detalle-avance">{s.detalle}</p>
                      )}
                    </td>
                    <td>
                      <span className="postulaciones-listado__etapa">{textoEtapaActual(p.etapa_actual)}</span>
                    </td>
                    <td className="tabla__alinear-derecha">
                      <Link
                        to={`/panel/postulaciones/${p.id}`}
                        className={`boton boton--chico ${evaluar ? 'boton--primario' : 'boton--secundario'}`}
                      >
                        {evaluar ? 'Evaluar' : 'Ver expediente'}
                      </Link>
                    </td>
                  </tr>
                )
              })}
            </tbody>
          </table>
        </div>
      )}
    </div>
  )
}