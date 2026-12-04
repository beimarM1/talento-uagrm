import { useEffect, useState } from 'react'
import {
  actualizarLibroAdmin,
  actualizarPreguntaAdmin,
  actualizarTiempoFamilia,
  crearLibroAdmin,
  crearPreguntaAdmin,
  eliminarPreguntaAdmin,
  obtenerCatalogoPruebasAdmin,
  obtenerFacultadesAdmin,
  obtenerJerarquiaBanco,
  obtenerPreguntasAdmin,
  subirImagenPreguntaAdmin,
} from '../../api/admin.js'
import { ErrorCarga, Esqueleto, Vacio } from '../../componentes/Estado.jsx'
import {
  claveDominoDesdeOpciones,
  opcionesBancoDesdeClave,
  PUNTOS_DOMINO,
} from '../../utilidades/dominosD48.js'

function librosVisiblesEnBanco(familias) {
  return (familias ?? []).map((familiaItem) => ({
    ...familiaItem,
    detalle: (familiaItem.detalle ?? []).filter((libroItem) => libroItem.activa !== false),
  }))
}

export default function BancoEvaluaciones() {
  const [familias, setFamilias] = useState(null)
  const [error, setError] = useState(null)
  const [familiaCodigo, setFamiliaCodigo] = useState('PERSONALIDAD')
  const [libroId, setLibroId] = useState(null)
  const [preguntas, setPreguntas] = useState([])
  const [total, setTotal] = useState(0)
  const [cargandoPreguntas, setCargandoPreguntas] = useState(true)
  const [marca, setMarca] = useState(0)
  const [facultades, setFacultades] = useState([])
  const [dimensiones, setDimensiones] = useState([])
  const [formLibro, setFormLibro] = useState(null)
  const [formPregunta, setFormPregunta] = useState(null)

  useEffect(() => {
    let activo = true
    obtenerJerarquiaBanco()
      .then((data) => {
        if (!activo) return
        const visibles = librosVisiblesEnBanco(data)
        setFamilias(visibles)
        const primera = visibles?.[0]
        const libro = primera?.detalle?.[0]
        if (primera) setFamiliaCodigo(primera.codigo)
        if (libro) setLibroId(libro.id)
        else setCargandoPreguntas(false)
      })
      .catch((err) => {
        if (activo) setError(err)
      })
    return () => {
      activo = false
    }
  }, [])

  useEffect(() => {
    obtenerFacultadesAdmin()
      .then((data) => setFacultades(data ?? []))
      .catch(() => setFacultades([]))
    obtenerCatalogoPruebasAdmin()
      .then((data) => setDimensiones(data?.dimensiones ?? []))
      .catch(() => setDimensiones([]))
  }, [])

  useEffect(() => {
    if (!libroId) return undefined
    let activo = true
    obtenerPreguntasAdmin({ prueba_id: libroId, page: 1, per_page: 500 })
      .then((respuesta) => {
        if (!activo) return
        setPreguntas(respuesta.data ?? [])
        setTotal(respuesta.meta?.total ?? respuesta.data?.length ?? 0)
      })
      .catch((err) => {
        if (activo) setError(err)
      })
      .finally(() => {
        if (activo) setCargandoPreguntas(false)
      })
    return () => {
      activo = false
    }
  }, [libroId, marca])

  if (error) {
    return <ErrorCarga error={error} onReintentar={() => window.location.reload()} />
  }

  if (!familias) {
    return <Esqueleto cantidad={3} />
  }

  const familia = familias.find((item) => item.codigo === familiaCodigo) ?? familias[0]
  const libro = familia?.detalle?.find((item) => item.id === libroId) ?? null
  const esLibroDominos = libro?.codigo === 'DOMINOS_D48'

  function elegirFamilia(codigo) {
    const siguiente = familias.find((item) => item.codigo === codigo)
    setCargandoPreguntas(true)
    setFamiliaCodigo(codigo)
    setLibroId(siguiente?.detalle?.[0]?.id ?? null)
    setPreguntas([])
    setTotal(0)
    if (!siguiente?.detalle?.[0]) setCargandoPreguntas(false)
  }

  async function recargar(seleccionarId) {
    const data = librosVisiblesEnBanco(await obtenerJerarquiaBanco())
    setFamilias(data)
    if (seleccionarId) {
      const duena = data.find((item) => item.detalle?.some((libroItem) => libroItem.id === seleccionarId))
      if (duena) setFamiliaCodigo(duena.codigo)
      setLibroId(seleccionarId)
      setMarca((valor) => valor + 1)
    }
  }

  async function cambiarActivo(item, activo) {
    const data = await actualizarLibroAdmin(item.id, {
      codigo: item.codigo,
      nombre: item.nombre,
      descripcion: item.descripcion ?? '',
      familia: familia.codigo,
      activo,
      facultad_ids: (item.facultades ?? []).map((facultad) => facultad.id),
    })
    setFamilias((lista) => lista.map((familiaItem) => (
      familiaItem.codigo !== familia.codigo
        ? familiaItem
        : {
            ...familiaItem,
            detalle: familiaItem.detalle.map((libroItem) => (
              libroItem.id === item.id
                ? {
                    ...libroItem,
                    activa: data.activa,
                    facultades: data.facultades,
                    nombre: data.nombre ?? libroItem.nombre,
                    descripcion: data.descripcion ?? libroItem.descripcion,
                  }
                : libroItem
            )),
          }
    )))
  }

  return (
    <div className="banco">
      <header className="banco__cabecera">
        <h1 className="titulo-pagina">Banco de evaluaciones</h1>
        <p className="panel__descripcion banco__cabecera-resumen">
          Familia, libro y preguntas. Cada libro se rinde completo.
        </p>
      </header>

      <div className="banco__familias" role="tablist" aria-label="Familias">
        {familias.map((item) => (
          <button
            key={item.codigo}
            type="button"
            role="tab"
            aria-selected={item.codigo === familia?.codigo}
            className={`banco__familia-pill${item.codigo === familia?.codigo ? ' banco__familia-pill--activa' : ''}`}
            onClick={() => elegirFamilia(item.codigo)}
          >
            <span className="banco__familia-nombre">{item.nombre}</span>
            <span className="banco__familia-meta">
              <span>{item.libros} {item.libros === 1 ? 'libro' : 'libros'}</span>
              <span>{item.modo_etiqueta}</span>
            </span>
          </button>
        ))}
      </div>

      {familia && (
        <TiempoFamilia
          item={familia}
          onGuardado={(codigo, config) => {
            setFamilias((lista) => lista.map((familiaItem) => (
              familiaItem.codigo === codigo
                ? {
                    ...familiaItem,
                    tiempo_pregunta_seg: config.tiempo_pregunta_seg ?? familiaItem.tiempo_pregunta_seg,
                    libros_por_postulante: config.libros_por_postulante ?? familiaItem.libros_por_postulante,
                  }
                : familiaItem
            )))
          }}
        />
      )}

      <div className="banco__cuerpo">
        <section className="banco__libros" aria-label="Libros">
          <div className="banco__columna-cabecera">
            <h2>Libros</h2>
            <button type="button" className="boton boton--chico" onClick={() => setFormLibro({})}>
              + Nuevo libro
            </button>
          </div>
          <div className="banco__libros-scroll">
          {familia?.detalle?.length ? (
            <ul className="banco__libros-lista">
              {familia.detalle.map((item) => {
                const sinFacultad = familia.codigo === 'HABILIDAD_ESPECIFICA' && !(item.facultades?.length)
                return (
                <li key={item.id}>
                  <div
                    className={`banco__libro-card${item.id === libro?.id ? ' banco__libro-card--activo' : ''}${item.activa === false ? ' banco__libro-card--inactivo' : ''}`}
                  >
                    <button
                      type="button"
                      className="banco__libro-seleccion"
                      onClick={() => {
                        setCargandoPreguntas(true)
                        setLibroId(item.id)
                      }}
                    >
                      <strong className="banco__libro-nombre">{item.nombre}</strong>
                      <span className="banco__codigo" title={item.codigo}>{item.codigo}</span>
                      <span className="banco__libro-meta">
                        {item.preguntas} preguntas
                        {familia.codigo === 'HABILIDAD_ESPECIFICA' && !sinFacultad && (
                          <> · {(item.facultades?.length ?? 0)} facultad{(item.facultades?.length ?? 0) === 1 ? '' : 'es'}</>
                        )}
                      </span>
                      {sinFacultad && (
                        <span className="banco__aviso-facultad" role="status">
                          Ninguna facultad vinculada
                        </span>
                      )}
                    </button>
                    <label className="banco__interruptor banco__interruptor--libro" aria-label={item.activa === false ? 'Activar libro' : 'Desactivar libro'}>
                      <input
                        type="checkbox"
                        checked={item.activa !== false}
                        onChange={(evento) => cambiarActivo(item, evento.target.checked).catch((err) => setError(err))}
                        onClick={(evento) => evento.stopPropagation()}
                      />
                      <span className="banco__interruptor-pista" aria-hidden="true" />
                    </label>
                  </div>
                </li>
                )
              })}
            </ul>
          ) : (
            <Vacio titulo="Esta familia no tiene libros" />
          )}
          </div>
        </section>

        <section className="banco__inspector" aria-label="Preguntas del libro">
          {libro && (
            <header className="banco__inspector-cabecera">
              <div>
                <span className="banco__badge">{familia.nombre}</span>
                <h2>{libro.nombre}</h2>
                <p className="banco__inspector-meta">
                  <span className="banco__codigo banco__codigo--inline" title={libro.codigo}>{libro.codigo}</span>
                  {' · '}{total} preguntas{libro.activa === false ? ' · Inactivo' : ''}
                </p>
                {familia.codigo === 'HABILIDAD_ESPECIFICA' && (
                  <p
                    className={`banco__libro-facultades-detalle${(libro.facultades?.length ?? 0) === 0 ? ' banco__aviso-facultad banco__aviso-facultad--bloque' : ''}`}
                  >
                    {(libro.facultades?.length ?? 0) > 0
                      ? libro.facultades.map((facultad) => facultad.sigla || facultad.nombre).join(', ')
                      : 'Ninguna facultad vinculada'}
                  </p>
                )}
              </div>
              <div className="banco__inspector-acciones">
                <button
                  type="button"
                  className="boton boton--chico boton--secundario"
                  onClick={() => setFormLibro({ libro })}
                >
                  Editar libro
                </button>
                <button
                  type="button"
                  className="boton boton--chico"
                  onClick={() => setFormPregunta(esLibroDominos ? preguntaVaciaDominos() : preguntaVacia())}
                >
                  + Agregar pregunta
                </button>
              </div>
            </header>
          )}

          <div className="banco__inspector-scroll">
            {cargandoPreguntas && <Esqueleto cantidad={4} />}

            {!cargandoPreguntas && libro && preguntas.length === 0 && (
              <Vacio titulo="Este libro todavía no tiene preguntas" />
            )}

            <ol className="banco__preguntas">
            {preguntas.map((pregunta) => (
              <li key={pregunta.id} className="banco__pregunta">
                <div className="banco__pregunta-cabecera">
                  <p className="banco__orden">
                    <span className="banco__orden-num">Ítem {pregunta.orden}</span>
                  </p>
                  <div className="banco__pregunta-acciones">
                    <button type="button" className="boton boton--chico boton--secundario" onClick={() => setFormPregunta(pregunta)}>
                      Editar
                    </button>
                    <button
                      type="button"
                      className="boton boton--chico boton--peligro"
                      onClick={() => {
                        if (!window.confirm('¿Eliminar esta pregunta?')) return
                        eliminarPreguntaAdmin(pregunta.id)
                          .then(() => recargar(libro.id))
                          .catch((err) => setError(err))
                      }}
                    >
                      Eliminar
                    </button>
                  </div>
                </div>
                {pregunta.dimension?.etiqueta && (
                  <p className="banco__factor">{pregunta.dimension.etiqueta}</p>
                )}
                <p className="banco__enunciado">{pregunta.enunciado}</p>
                {pregunta.imagen_url && (
                  <img
                    src={pregunta.imagen_url}
                    alt=""
                    className={`banco__lamina${esLibroDominos ? ' banco__lamina--dominos-lista' : ''}`}
                  />
                )}
                {esLibroDominos ? (
                  <p className="banco__dominos-resumen">
                    Respuesta: 49 fichas (0–6 arriba y abajo).{' '}
                    <strong>Clave:</strong> {claveDominoDesdeOpciones(pregunta.opciones)?.texto ?? '—'}
                  </p>
                ) : (
                  <ul className="banco__opciones">
                    {pregunta.opciones?.map((opcion) => (
                      <li key={opcion.id}>
                        <span><b>{opcion.etiqueta}</b> {opcion.texto}</span>
                        <strong className="banco__puntaje">{Number(opcion.puntaje)}</strong>
                      </li>
                    ))}
                  </ul>
                )}
              </li>
            ))}
          </ol>
          </div>
        </section>
      </div>

      {formLibro !== null && familia && (
        <FormularioLibro
          familia={familia}
          facultades={facultades}
          libroInicial={formLibro.libro ?? null}
          onCerrar={() => setFormLibro(null)}
          onGuardado={(data) => {
            setFormLibro(null)
            recargar(data.id).catch((err) => setError(err))
          }}
        />
      )}

      {formPregunta && libro && (
        <FormularioPregunta
          libro={libro}
          familia={familia.codigo}
          dimensiones={dimensiones}
          pregunta={formPregunta.id ? formPregunta : null}
          onCerrar={() => setFormPregunta(null)}
          onGuardado={() => {
            setFormPregunta(null)
            recargar(libro.id).catch((err) => setError(err))
          }}
        />
      )}
    </div>
  )
}

function preguntaVacia() {
  return {
    enunciado: '',
    imagen_archivo_id: null,
    imagen_url: null,
    dimension_id: '',
    opciones: [
      { etiqueta: 'A', texto: '', puntaje: 0 },
      { etiqueta: 'B', texto: '', puntaje: 0 },
    ],
  }
}

function preguntaVaciaDominos() {
  return {
    enunciado:
      'Observe la serie de dominós en la lámina y determine qué ficha completa el espacio vacío. '
      + 'Indique puntos de la mitad superior (0–6) y de la inferior (0–6).',
    imagen_archivo_id: null,
    imagen_url: null,
    dimension_id: '',
    opciones: [],
  }
}

function TiempoFamilia({ item, onGuardado }) {
  const [borradorSeg, setBorradorSeg] = useState(null)
  const [borradorLibros, setBorradorLibros] = useState(null)
  const [guardando, setGuardando] = useState(false)
  const [aviso, setAviso] = useState(null)
  const segundos = borradorSeg ?? item.tiempo_pregunta_seg ?? 60
  const librosPorEstudiante = borradorLibros ?? item.libros_por_postulante ?? 1

  async function guardar(evento) {
    evento.preventDefault()
    setGuardando(true)
    setAviso(null)
    try {
      const data = await actualizarTiempoFamilia(item.codigo, {
        tiempo_pregunta_seg: Number(segundos),
        libros_por_postulante: Number(librosPorEstudiante),
      })
      setBorradorSeg(null)
      setBorradorLibros(null)
      onGuardado(item.codigo, data)
    } catch (err) {
      setAviso(err.message || 'No se pudo guardar la configuración.')
    } finally {
      setGuardando(false)
    }
  }

  const textoAyuda = Number(librosPorEstudiante) === 0
    ? 'Cada estudiante rendirá todos los libros activos de esta familia (rotando sin repetir libro).'
    : `Cada estudiante rendirá ${librosPorEstudiante} libro(s) distinto(s) de esta familia.`

  return (
    <div className="banco__tiempo-bar">
      <div className="banco__tiempo-bar-cabecera">
        <p className="banco__tiempo-titulo">
          Reglas de <strong>{item.nombre}</strong> para cada postulante
        </p>
        <p className="banco__tiempo-ayuda">{textoAyuda}</p>
      </div>
      <form className="banco__tiempo-form" onSubmit={guardar}>
        <label>
          Segundos por pregunta
          <input
            type="number"
            min="5"
            max="3600"
            value={segundos}
            onChange={(evento) => setBorradorSeg(evento.target.value)}
          />
        </label>
        <label title="0 = todos los libros activos de esta familia">
          Libros por estudiante
          <input
            type="number"
            min="0"
            max="20"
            value={librosPorEstudiante}
            onChange={(evento) => setBorradorLibros(evento.target.value)}
          />
        </label>
        <button type="submit" className="boton boton--chico" disabled={guardando}>
          {guardando ? '…' : 'Guardar'}
        </button>
      </form>
      {aviso && <p className="banco__tiempo-aviso">{aviso}</p>}
    </div>
  )
}

function FormularioLibro({ familia, facultades, libroInicial, onCerrar, onGuardado }) {
  const edicion = libroInicial != null
  const [nombre, setNombre] = useState(libroInicial?.nombre ?? '')
  const [codigo, setCodigo] = useState(libroInicial?.codigo ?? '')
  const [descripcion, setDescripcion] = useState(libroInicial?.descripcion ?? '')
  const [activo, setActivo] = useState(libroInicial?.activa !== false)
  const [facultadIds, setFacultadIds] = useState(() => (libroInicial?.facultades ?? []).map((f) => f.id))
  const [aviso, setAviso] = useState(null)
  const [guardando, setGuardando] = useState(false)
  const especifica = familia.codigo === 'HABILIDAD_ESPECIFICA'

  async function guardar(evento) {
    evento.preventDefault()
    if (especifica && facultadIds.length === 0) {
      setAviso('Selecciona al menos una facultad.')
      return
    }
    setGuardando(true)
    setAviso(null)
    try {
      const cuerpo = {
        nombre,
        codigo: codigo.trim() || libroInicial?.codigo,
        descripcion,
        familia: familia.codigo,
        activo,
        facultad_ids: especifica ? facultadIds : [],
      }
      const data = edicion
        ? await actualizarLibroAdmin(libroInicial.id, cuerpo)
        : await crearLibroAdmin({
          ...cuerpo,
          codigo: codigo.trim() || null,
        })
      onGuardado(data)
    } catch (err) {
      setAviso(err.message || (edicion ? 'No se pudo guardar el libro.' : 'No se pudo crear el libro.'))
      setGuardando(false)
    }
  }

  return (
    <div className="banco__dialogo" role="dialog" aria-modal="true" aria-label={edicion ? 'Editar libro' : 'Nuevo libro'}>
      <form className="banco__dialogo-caja" onSubmit={guardar}>
        <h2>{edicion ? 'Editar libro' : `Nuevo libro de ${familia.nombre}`}</h2>
        <label>
          Nombre
          <input value={nombre} onChange={(evento) => setNombre(evento.target.value)} required maxLength={120} />
        </label>
        <label>
          Código
          <input
            value={codigo}
            onChange={(evento) => setCodigo(evento.target.value)}
            placeholder={edicion ? undefined : 'Se genera si lo dejas vacío'}
            readOnly={edicion}
            aria-readonly={edicion}
          />
        </label>
        <label>
          Descripción
          <textarea value={descripcion} onChange={(evento) => setDescripcion(evento.target.value)} rows={3} />
        </label>
        <label className="banco__interruptor banco__interruptor--fila">
          <input type="checkbox" checked={activo} onChange={(evento) => setActivo(evento.target.checked)} />
          <span className="banco__interruptor-pista" aria-hidden="true" />
          <span>Activo para las próximas postulaciones</span>
        </label>
        {especifica && (
          <fieldset className="banco__facultades-editor">
            <legend>Facultades donde aplica este libro</legend>
            {facultades.map((facultad) => (
              <label key={facultad.id}>
                <input
                  type="checkbox"
                  checked={facultadIds.includes(facultad.id)}
                  onChange={(evento) => {
                    setFacultadIds((lista) => (
                      evento.target.checked ? [...lista, facultad.id] : lista.filter((id) => id !== facultad.id)
                    ))
                  }}
                />
                {facultad.sigla ? `${facultad.sigla} — ${facultad.nombre}` : facultad.nombre}
              </label>
            ))}
          </fieldset>
        )}
        {aviso && <p className="aviso aviso--error">{aviso}</p>}
        <div className="banco__dialogo-acciones">
          <button type="button" className="boton boton--secundario" onClick={onCerrar}>Cancelar</button>
          <button type="submit" className="boton" disabled={guardando}>
            {guardando ? 'Guardando…' : (edicion ? 'Guardar cambios' : 'Crear libro')}
          </button>
        </div>
      </form>
    </div>
  )
}

function FormularioPregunta({ libro, familia, dimensiones, pregunta, onCerrar, onGuardado }) {
  const esDominos = libro?.codigo === 'DOMINOS_D48'
  const claveInicial = claveDominoDesdeOpciones(pregunta?.opciones)?.mitades ?? { arriba: 0, abajo: 0 }
  const exigeDimension = familia === 'PERSONALIDAD' || familia === 'HABILIDAD_BLANDA'
  const [enunciado, setEnunciado] = useState(pregunta?.enunciado ?? '')
  const [imagenId, setImagenId] = useState(pregunta?.imagen_archivo_id ?? null)
  const [imagenUrl, setImagenUrl] = useState(pregunta?.imagen_url ?? null)
  const [dimensionId, setDimensionId] = useState(pregunta?.dimension_id ? String(pregunta.dimension_id) : '')
  const [claveArriba, setClaveArriba] = useState(claveInicial.arriba)
  const [claveAbajo, setClaveAbajo] = useState(claveInicial.abajo)
  const [opciones, setOpciones] = useState(pregunta?.opciones?.map((opcion) => ({
    id: opcion.id,
    etiqueta: opcion.etiqueta,
    texto: opcion.texto,
    puntaje: Number(opcion.puntaje),
  })) ?? preguntaVacia().opciones)
  const [aviso, setAviso] = useState(null)
  const [guardando, setGuardando] = useState(false)
  const factores = dimensiones.filter((dimension) => dimension.tipo === familia)

  function cambiarOpcion(indice, campo, valor) {
    setOpciones((lista) => lista.map((opcion, i) => (i === indice ? { ...opcion, [campo]: valor } : opcion)))
  }

  function marcarCorrecta(indice) {
    setOpciones((lista) => lista.map((opcion, i) => ({ ...opcion, puntaje: i === indice ? 1 : 0 })))
  }

  async function subir(evento) {
    const archivo = evento.target.files?.[0]
    if (!archivo) return
    setAviso(null)
    try {
      const recorte = archivo.type === 'image/svg+xml' ? archivo : await recortarCuadrado(archivo)
      const subida = await subirImagenPreguntaAdmin(recorte)
      setImagenId(subida.id)
      setImagenUrl(subida.url)
    } catch (err) {
      setAviso(err.message || 'No se pudo subir la imagen.')
    }
  }

  async function guardar(evento) {
    evento.preventDefault()
    setGuardando(true)
    setAviso(null)
    const opcionesPayload = esDominos
      ? opcionesBancoDesdeClave(claveArriba, claveAbajo, pregunta?.opciones)
      : opciones.map((opcion) => ({
          id: opcion.id,
          etiqueta: opcion.etiqueta,
          texto: opcion.texto,
          puntaje: Number(opcion.puntaje),
        }))

    const cuerpo = {
      prueba_id: libro.id,
      enunciado,
      imagen_archivo_id: imagenId,
      dimension_id: dimensionId ? Number(dimensionId) : null,
      opciones: opcionesPayload,
    }
    try {
      if (pregunta?.id) await actualizarPreguntaAdmin(pregunta.id, cuerpo)
      else await crearPreguntaAdmin(cuerpo)
      onGuardado()
    } catch (err) {
      setAviso(err.message || 'No se pudo guardar la pregunta.')
      setGuardando(false)
    }
  }

  return (
    <div className="banco__dialogo" role="dialog" aria-modal="true" aria-label="Pregunta">
      <form className="banco__dialogo-caja" onSubmit={guardar}>
        <h2>{pregunta?.id ? `Editar ítem ${pregunta.orden}` : `Nueva pregunta de ${libro.nombre}`}</h2>
        <label>
          Enunciado
          <textarea value={enunciado} onChange={(evento) => setEnunciado(evento.target.value)} rows={4} />
        </label>
        <label>
          Imagen recortada
          <input type="file" accept="image/*" onChange={subir} />
        </label>
        {imagenUrl && <img src={imagenUrl} alt="" className="banco__lamina" />}
        {exigeDimension && (
          <label>
            Factor o dimensión
            <select value={dimensionId} onChange={(evento) => setDimensionId(evento.target.value)} required>
              <option value="">Selecciona</option>
              {factores.map((dimension) => (
                <option key={dimension.id} value={dimension.id}>
                  {dimension.factor ? `Factor ${dimension.factor} — ${dimension.nombre}` : dimension.nombre}
                </option>
              ))}
            </select>
          </label>
        )}
        {esDominos ? (
          <fieldset className="banco__dominos-clave-form">
            <legend>Clave correcta (ficha que completa el espacio)</legend>
            <p className="banco__dominos-clave-form-ayuda">
              Al guardar se crean las 49 fichas posibles (0–6 arriba y abajo); solo una lleva puntaje 1.
            </p>
            <div className="banco__dominos-clave-form-filas">
              <label>
                Mitad superior
                <select
                  value={claveArriba}
                  onChange={(evento) => setClaveArriba(Number(evento.target.value))}
                  required
                >
                  {PUNTOS_DOMINO.map((punto) => (
                    <option key={`ca-${punto}`} value={punto}>
                      {punto}
                    </option>
                  ))}
                </select>
              </label>
              <label>
                Mitad inferior
                <select
                  value={claveAbajo}
                  onChange={(evento) => setClaveAbajo(Number(evento.target.value))}
                  required
                >
                  {PUNTOS_DOMINO.map((punto) => (
                    <option key={`cb-${punto}`} value={punto}>
                      {punto}
                    </option>
                  ))}
                </select>
              </label>
            </div>
            <p className="banco__dominos-resumen">
              Vista previa de clave: <strong>[{claveArriba}|{claveAbajo}]</strong>
            </p>
          </fieldset>
        ) : (
          <fieldset>
            <legend>Opciones</legend>
            {opciones.map((opcion, indice) => (
              <div key={opcion.id ?? indice} className="banco__opcion-editor">
                <input
                  value={opcion.etiqueta}
                  maxLength={16}
                  aria-label="Letra"
                  onChange={(evento) => cambiarOpcion(indice, 'etiqueta', evento.target.value.toUpperCase())}
                  required
                />
                <input
                  value={opcion.texto}
                  aria-label="Texto de la opción"
                  onChange={(evento) => cambiarOpcion(indice, 'texto', evento.target.value)}
                  required
                />
                <input
                  type="number"
                  min="0"
                  max="5"
                  step="1"
                  aria-label="Puntaje"
                  value={opcion.puntaje}
                  onChange={(evento) => cambiarOpcion(indice, 'puntaje', evento.target.value)}
                  required
                />
                <button type="button" className="boton boton--chico boton--secundario" onClick={() => marcarCorrecta(indice)}>
                  Correcta
                </button>
              </div>
            ))}
            {opciones.length < 8 && (
              <button
                type="button"
                className="boton boton--chico boton--secundario"
                onClick={() => setOpciones((lista) => [...lista, { etiqueta: String.fromCharCode(65 + lista.length), texto: '', puntaje: 0 }])}
              >
                Otra opción
              </button>
            )}
          </fieldset>
        )}
        {aviso && <p className="aviso aviso--error">{aviso}</p>}
        <div className="banco__dialogo-acciones">
          <button type="button" className="boton boton--secundario" onClick={onCerrar}>Cancelar</button>
          <button type="submit" className="boton" disabled={guardando}>{guardando ? 'Guardando…' : 'Guardar pregunta'}</button>
        </div>
      </form>
    </div>
  )
}

async function recortarCuadrado(archivo) {
  const bitmap = await createImageBitmap(archivo)
  const lado = Math.min(bitmap.width, bitmap.height)
  const origenX = Math.floor((bitmap.width - lado) / 2)
  const origenY = Math.floor((bitmap.height - lado) / 2)
  const destino = Math.min(lado, 1200)
  const lienzo = document.createElement('canvas')
  lienzo.width = destino
  lienzo.height = destino
  lienzo.getContext('2d').drawImage(bitmap, origenX, origenY, lado, lado, 0, 0, destino, destino)
  const blob = await new Promise((resolver) => lienzo.toBlob(resolver, 'image/png'))
  return new File([blob], 'pregunta.png', { type: 'image/png' })
}