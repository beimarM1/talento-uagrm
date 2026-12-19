import { useState } from 'react'
import { Download, FileSpreadsheet, Printer } from 'lucide-react'
import { consultarReporte, obtenerCatalogoReportes } from '../../api/admin.js'
import { ErrorCarga, Esqueleto, Vacio } from '../../componentes/Estado.jsx'
import { useConsulta } from '../../utilidades/useConsulta.js'
import { crearArchivo, descargar, imprimirReporte, mostrarDato, tituloColumna } from '../../utilidades/exportarReporte.js'

const CAMPOS = {
  desde: 'Desde', hasta: 'Hasta', facultad_id: 'Facultad', carrera_id: 'Carrera',
  empresa_id: 'Empresa', proceso_id: 'Convocatoria o proceso', cargo: 'Cargo',
  estado_informe: 'Estado del informe', fecha_informe: 'Aplicar fechas a',
  estado: 'Estado de postulación', tipo: 'Tipo de evaluación', prueba_id: 'Instrumento',
}

function opciones(catalogo, reporte, campo, filtros) {
  if (campo === 'fecha_informe') return [
    { id: 'POSTULACION', nombre: 'Postulación' }, { id: 'DESPACHO', nombre: 'Despacho' },
  ]
  let lista = catalogo[campo] ?? []
  if (campo === 'carrera_id' && filtros.facultad_id) {
    lista = lista.filter(c => String(c.facultad_id) === filtros.facultad_id)
  }
  if (campo === 'prueba_id' && filtros.tipo) lista = lista.filter(p => p.tipo === filtros.tipo)
  if (campo === 'proceso_id' && ['REP03', 'REP09'].includes(reporte.codigo)) {
    lista = lista.filter(p => p.tipo === (reporte.codigo === 'REP03' ? 'TALENTO' : 'EMPRESA'))
  }
  return lista.map(item => typeof item === 'string' ? { id: item, nombre: item.replaceAll('_', ' ') } : item)
}

function ConsultaReporte({ catalogo, reporte }) {
  const [filtros, setFiltros] = useState({})
  const [aplicados, setAplicados] = useState({})
  const [pagina, setPagina] = useState(1)
  const [exportando, setExportando] = useState(false)
  const [errorArchivo, setErrorArchivo] = useState('')
  const parametros = { codigo: reporte.codigo, ...aplicados }
  const consulta = useConsulta(consultarReporte, { ...parametros, pagina })
  const { filas = [], total = 0, paginas = 0 } = consulta.datos ?? {}
  const claves = Object.keys(filas[0] ?? {})
  const titulo = reporte.codigo + ' · ' + reporte.nombre
  const descripcion = Object.entries(aplicados).map(([campo, valor]) => {
    const opcion = opciones(catalogo, reporte, campo, aplicados).find(o => String(o.id) === valor)
    return CAMPOS[campo] + ' ' + (opcion?.nombre ?? valor)
  }).join(' · ')
  const fecha = valores => valores.fecha_informe === 'DESPACHO' ? 'Despacho del informe' : reporte.fecha
  const detalle = fecha(aplicados) + ' · ' + (descripcion || 'Sin filtros')
  const pendiente = Object.keys(CAMPOS).some(campo => (filtros[campo] || '') !== (aplicados[campo] || ''))

  function cambiar(campo, valor) {
    const nuevos = { ...filtros, [campo]: valor }
    if (campo === 'facultad_id') delete nuevos.carrera_id
    if (campo === 'tipo') delete nuevos.prueba_id
    setFiltros(nuevos)
  }

  function aplicar(valores) {
    setErrorArchivo('')
    setPagina(1)
    const activos = Object.fromEntries(Object.entries(valores)
      .map(([campo, valor]) => [campo, valor.trim()]).filter(([, valor]) => valor))
    setFiltros(activos)
    setAplicados(activos)
    if (!pendiente && pagina === 1) consulta.refrescar()
  }

  async function exportar(formato) {
    setErrorArchivo('')
    setExportando(true)
    try {
      const { filas: todas } = await consultarReporte({ ...parametros, exportar: 1 })
      if (!todas.length) throw new Error('No hay resultados para exportar. Actualiza la consulta.')
      if (formato === 'imprimir') imprimirReporte(titulo, detalle, todas)
      else descargar(await crearArchivo(formato, titulo, detalle, todas), reporte.codigo + '.' + formato)
    } catch (error) {
      setErrorArchivo(error.message)
    } finally {
      setExportando(false)
    }
  }

  return (
    <>
      <form onSubmit={e => { e.preventDefault(); aplicar(filtros) }}>
        <fieldset className="reportes__filtros" disabled={exportando}>
          <legend>Fecha de referencia · {fecha(filtros)}</legend>
          {['desde', 'hasta', ...reporte.filtros].map(campo => (
            <label key={campo}>{CAMPOS[campo]}
              {campo === 'desde' || campo === 'hasta' ? (
                <input type="date" value={filtros[campo] ?? ''} min={campo === 'hasta' ? filtros.desde : undefined}
                  onChange={e => cambiar(campo, e.target.value)} />
              ) : campo === 'cargo' ? (
                <input placeholder="Buscar por cargo" maxLength={150} value={filtros.cargo ?? ''}
                  onChange={e => cambiar(campo, e.target.value)} />
              ) : (
                <select value={filtros[campo] ?? (campo === 'fecha_informe' ? 'POSTULACION' : '')} onChange={e => cambiar(campo, e.target.value)}>
                  {campo !== 'fecha_informe' && <option value="">Todos</option>}
                  {opciones(catalogo, reporte, campo, filtros).map(o => <option key={o.id} value={o.id}>{o.nombre}</option>)}
                </select>
              )}
            </label>
          ))}
          <div className="reportes__acciones">
            <button type="submit" className="boton boton--primario">Consultar</button>
            <button type="button" className="boton boton--secundario" onClick={() => aplicar({})}>Limpiar</button>
          </div>
        </fieldset>
      </form>
      {reporte.codigo === 'REP05' && (
        <p className="panel__descripcion">Las realizadas sin nota ya se entregaron. Las finalizadas tienen una calificación registrada.</p>
      )}
      {reporte.codigo === 'REP06' && <p className="panel__descripcion">Puntajes normalizados sobre 100.</p>}
      {pendiente && <p role="status">Pulsa Consultar para aplicar los cambios y habilitar la exportación.</p>}
      {consulta.cargando ? <Esqueleto cantidad={1} /> : consulta.error ? (
        <ErrorCarga error={consulta.error} onReintentar={consulta.reintentar} />
      ) : !filas.length ? <Vacio titulo="Sin resultados para esta consulta" /> : (
        <>
          <div className="seccion__cabecera">
            <p role="status"><strong>{mostrarDato(total)} filas</strong> · {detalle}</p>
            <div className="reportes__acciones">
              {[
                ['pdf', 'Exportar a PDF', Download],
                ['xlsx', 'Exportar a Excel', FileSpreadsheet],
                ['imprimir', 'Imprimir', Printer],
              ].map(([formato, texto, Icono]) => (
                <button type="button" key={formato} className="boton boton--secundario boton--chico"
                  disabled={pendiente || exportando} onClick={() => exportar(formato)}>
                  <Icono size={16} aria-hidden="true" /> {texto}
                </button>
              ))}
            </div>
          </div>
          {exportando && <p role="status">Preparando todas las filas…</p>}
          {errorArchivo && <p className="aviso aviso--error" role="alert">{errorArchivo}</p>}
          <div className="tabla-envoltura">
            <table className="tabla" aria-label={titulo}>
              <thead><tr>{claves.map(clave => <th key={clave} scope="col">{tituloColumna(clave)}</th>)}</tr></thead>
              <tbody>{filas.map((fila, i) => (
                <tr key={i}>{claves.map(clave => (
                  <td key={clave} className={typeof fila[clave] === 'number' ? 'numero' : undefined}>
                    {mostrarDato(fila[clave])}
                  </td>
                ))}</tr>
              ))}</tbody>
            </table>
          </div>
          {paginas > 1 && (
            <nav className="reportes__acciones" aria-label="Páginas del reporte">
              <button className="boton boton--secundario" disabled={pagina === 1 || exportando} onClick={() => setPagina(pagina - 1)}>Anterior</button>
              <span>Página {pagina} de {paginas}</span>
              <button className="boton boton--secundario" disabled={pagina >= paginas || exportando} onClick={() => setPagina(pagina + 1)}>Siguiente</button>
            </nav>
          )}
        </>
      )}
    </>
  )
}

export default function Reportes() {
  const catalogo = useConsulta(obtenerCatalogoReportes)
  const [codigo, setCodigo] = useState('')
  if (catalogo.error) return <ErrorCarga error={catalogo.error} onReintentar={catalogo.reintentar} />
  if (catalogo.cargando) return <Esqueleto />
  const { reportes } = catalogo.datos
  const reporte = reportes.find(r => r.codigo === codigo) ?? reportes[0]
  return (
    <section className="tarjeta estadisticas__bloque">
      <label className="estadisticas__periodo">Reporte administrativo
        <select value={reporte.codigo} onChange={e => setCodigo(e.target.value)}>
          {reportes.map(r => <option value={r.codigo} key={r.codigo}>{r.codigo} · {r.nombre}</option>)}
        </select>
      </label>
      <ConsultaReporte key={reporte.codigo} catalogo={catalogo.datos} reporte={reporte} />
    </section>
  )
}
