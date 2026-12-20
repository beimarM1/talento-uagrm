import { useEffect, useRef, useState } from 'react'
import { Link, useSearchParams } from 'react-router'
import { obtenerConvocatorias, obtenerFacultades, obtenerPerfiles } from '../api/publico.js'
import { ErrorCarga, Esqueleto, Vacio } from '../componentes/Estado.jsx'
import { useSesion } from '../sesion/SesionContext.jsx'
import { formatearFecha, formatearPuntaje } from '../utilidades/formato.js'
import { inicioDe, puedeEntrarAlPanel } from '../utilidades/roles.js'
import { INSTITUCIONAL } from '../utilidades/institucional.js'
import { useConsulta } from '../utilidades/useConsulta.js'

const PASOS_EGRESADO = [
  { titulo: 'Crea tu cuenta', texto: 'Regístrate con tus datos personales y académicos, incluido tu PPA.' },
  { titulo: 'Postula', texto: 'Elige una convocatoria abierta de tu carrera. Solo se exige alcanzar el PPA mínimo.' },
  { titulo: 'Sube tus documentos', texto: 'Carga tu CV, cédula, fotografía e histórico académico para pasar a revisión.' },
]

const PASOS_EMPRESA = [
  {
    titulo: 'Registra tu empresa',
    texto:
      'En un solo formulario creas la cuenta de acceso y tu primera vacante queda abierta como borrador en el panel de empresa.',
  },
  {
    titulo: 'Completa la vacante y paga',
    texto:
      'Define el puesto, el perfil ideal (16PF y habilidades blandas), registra quién rendirá la evaluación y paga según la cantidad de candidatos para activar sus accesos.',
  },
  {
    titulo: 'Revisa informes en tu panel',
    texto:
      'La consultora revisa la solicitud cuando corresponde; los candidatos rinden las pruebas y tú consultas los informes de resultado desde el detalle de cada vacante.',
  },
]

const PREVIEW_PERFILES = 3

function textoPuesto(posicion) {
  return `${posicion}.º puesto`
}

function esPrimerPuesto(perfil) {
  return Boolean(perfil.es_top || perfil.posicion === 1)
}

function textoEgreso(anio) {
  return anio ? `Egreso ${anio}` : 'Egreso —'
}

export default function Bienvenida() {
  const [parametros] = useSearchParams()
  const busqueda = parametros.get('q')?.trim() ?? ''

  return <ContenidoBienvenida key={busqueda} busqueda={busqueda} />
}

function ContenidoBienvenida({ busqueda }) {
  const { usuario } = useSesion()
  const inicioPublico = !usuario && !busqueda

  const [filtros, setFiltros] = useState({ facultad_id: '', carrera_id: '' })
  const [pagina, setPagina] = useState(1)
  const [soloTop, setSoloTop] = useState(inicioPublico)
  const [verTodosPerfiles, setVerTodosPerfiles] = useState(false)
  const tituloResultados = useRef(null)

  useEffect(() => {
    if (busqueda) {
      window.scrollTo(0, 0)
      tituloResultados.current?.focus({ preventScroll: true })
    }
  }, [busqueda])

  const facultades = useConsulta(obtenerFacultades)
  const convocatorias = useConsulta(obtenerConvocatorias, { ...filtros, q: busqueda })
  const perfiles = useConsulta(obtenerPerfiles, { ...filtros, q: busqueda, solo_top: soloTop, page: pagina })

  const carreras = (facultades.datos ?? [])
    .filter((facultad) => !filtros.facultad_id || String(facultad.id) === filtros.facultad_id)
    .flatMap((facultad) => facultad.carreras)

  function cambiarFacultad(evento) {
    const facultadId = evento.target.value
    const facultad = facultades.datos?.find((f) => String(f.id) === facultadId)
    const carreraSigue = !facultad || facultad.carreras.some((c) => String(c.id) === filtros.carrera_id)

    setFiltros({ facultad_id: facultadId, carrera_id: carreraSigue ? filtros.carrera_id : '' })
    setPagina(1)
  }

  function cambiarCarrera(evento) {
    setFiltros({ ...filtros, carrera_id: evento.target.value })
    setPagina(1)
  }

  const hayFiltroCarrera = Boolean(filtros.facultad_id || filtros.carrera_id)
  const filtrosCarrera = (
    <FiltrosFacultadCarrera
      facultades={facultades}
      carreras={carreras}
      filtros={filtros}
      onFacultad={cambiarFacultad}
      onCarrera={cambiarCarrera}
    />
  )

  const seccionConvocatorias = (
    <SeccionConvocatorias
      busqueda={busqueda}
      usuario={usuario}
      convocatorias={convocatorias}
      idSeccion={inicioPublico ? 'convocatorias' : undefined}
      filtros={filtrosCarrera}
    />
  )

  const seccionPerfiles = (
    <SeccionPerfiles
      busqueda={busqueda}
      inicioPublico={inicioPublico}
      perfiles={perfiles}
      soloTop={soloTop}
      setSoloTop={setSoloTop}
      setPagina={setPagina}
      pagina={pagina}
      verTodosPerfiles={verTodosPerfiles}
      setVerTodosPerfiles={setVerTodosPerfiles}
      filtros={filtrosCarrera}
      hayFiltroCarrera={hayFiltroCarrera}
    />
  )

  if (inicioPublico) {
    return (
      <div className="landing-publica">
        <PortadaPublica />
        {seccionPerfiles}
        <BloqueParaEmpresas />
        {seccionConvocatorias}
        <SeccionComoFunciona />
      </div>
    )
  }

  return (
    <>
      {busqueda ? (
        <section className="contenedor seccion" aria-labelledby="titulo-resultados">
          <div className="seccion__cabecera">
            <h1 id="titulo-resultados" className="titulo-pagina" ref={tituloResultados} tabIndex={-1}>
              Resultados para «{busqueda}»
            </h1>
            <Link to="/" className="enlace-accion">
              Limpiar búsqueda
            </Link>
          </div>
        </section>
      ) : (
        <PortadaBienvenida usuario={usuario} />
      )}

      {seccionConvocatorias}
      {seccionPerfiles}
    </>
  )
}

function PortadaPublica() {
  const fondo = `url("${INSTITUCIONAL.campusPortada}")`

  return (
    <section className="portada portada--institucional" style={{ '--portada-fondo': fondo }}>
      <div className="portada__fondo" aria-hidden="true" />
      <div className="portada__velo" aria-hidden="true" />

      <div className="contenedor portada__contenido portada__contenido--hero">
        <div className="portada__identidad">
          <img src={INSTITUCIONAL.uagrmLogo} alt="Universidad Autónoma Gabriel René Moreno" className="portada__logo-uagrm" width={160} height={48} decoding="async" />
          <img
            src={INSTITUCIONAL.empresaJuniorLogo}
            alt="Empresa Junior de Administración de Empresas"
            className="portada__logo-ej"
            width={140}
            height={48}
            decoding="async"
          />
        </div>

        <h1 className="portada__titulo">Conectamos egresados evaluados con empresas que buscan talento</h1>

        <div className="portada__acciones portada__acciones--hero">
          <Link to="/registro" className="boton boton--hero">
            Soy egresado
          </Link>
          <Link to="/empresa/registro" className="boton boton--hero boton--hero-secundario">
            Soy empresa
          </Link>
        </div>
      </div>
    </section>
  )
}

function BloqueParaEmpresas() {
  return (
    <section className="contenedor seccion bloque-empresas" aria-labelledby="titulo-empresas">
      <div className="bloque-empresas__intro">
        <h2 id="titulo-empresas">Para empresas</h2>
        <p className="seccion__descripcion">
          Contrata evaluaciones a la medida de tu vacante: defines el perfil, registras candidatos y recibes informes cuando
          terminan el proceso.
        </p>
      </div>
      <ol className="pasos pasos--empresas">
        {PASOS_EMPRESA.map((paso, indice) => (
          <li key={paso.titulo} className="paso">
            <span className="paso__numero" aria-hidden="true">
              {indice + 1}
            </span>
            <h3>{paso.titulo}</h3>
            <p>{paso.texto}</p>
          </li>
        ))}
      </ol>
      <p className="bloque-empresas__cta">
        <Link to="/empresa/registro" className="boton">
          Registrar mi empresa
        </Link>
      </p>
    </section>
  )
}

function SeccionComoFunciona() {
  return (
    <section className="contenedor seccion" aria-labelledby="titulo-pasos">
      <h2 id="titulo-pasos">Cómo funciona</h2>
      <p className="seccion__descripcion">Si eres egresado y quieres postular a una convocatoria de talento universitario.</p>
      <ol className="pasos">
        {PASOS_EGRESADO.map((paso, indice) => (
          <li key={paso.titulo} className="paso">
            <span className="paso__numero" aria-hidden="true">
              {indice + 1}
            </span>
            <h3>{paso.titulo}</h3>
            <p>{paso.texto}</p>
          </li>
        ))}
      </ol>
    </section>
  )
}

function FiltrosFacultadCarrera({ facultades, carreras, filtros, onFacultad, onCarrera }) {
  return (
    <>
      <form
        className="filtros filtros--convocatorias"
        aria-label="Filtrar por facultad y carrera"
        onSubmit={(e) => e.preventDefault()}
      >
        <label className="filtros__campo">
          <span>Facultad</span>
          <select value={filtros.facultad_id} onChange={onFacultad} disabled={!facultades.datos}>
            <option value="">Todas las facultades</option>
            {facultades.datos?.map((facultad) => (
              <option key={facultad.id} value={facultad.id}>
                {facultad.nombre}
              </option>
            ))}
          </select>
        </label>

        <label className="filtros__campo">
          <span>Carrera</span>
          <select value={filtros.carrera_id} onChange={onCarrera} disabled={!facultades.datos}>
            <option value="">Todas las carreras</option>
            {carreras.map((carrera) => (
              <option key={carrera.id} value={carrera.id}>
                {carrera.nombre}
              </option>
            ))}
          </select>
        </label>
      </form>
      {facultades.error && <ErrorCarga error={facultades.error} onReintentar={facultades.reintentar} />}
    </>
  )
}

function SeccionConvocatorias({ busqueda, usuario, convocatorias, idSeccion, filtros }) {
  return (
    <section
      id={idSeccion ?? 'convocatorias'}
      className="contenedor seccion seccion--convocatorias"
      aria-labelledby="titulo-convocatorias"
      aria-busy={convocatorias.cargando}
    >
      <h2 id="titulo-convocatorias">Convocatorias abiertas</h2>
      {filtros}

      {convocatorias.error && <ErrorCarga error={convocatorias.error} onReintentar={convocatorias.reintentar} />}

      {convocatorias.datos === null && !convocatorias.error && <Esqueleto />}

      {convocatorias.datos?.length === 0 && (
        <Vacio titulo={busqueda ? 'No se encontraron convocatorias abiertas' : 'No hay convocatorias abiertas con estos filtros'}>
          {busqueda ? 'Prueba con otro nombre, carrera o facultad.' : 'Vuelve pronto o prueba con otra carrera.'}
        </Vacio>
      )}

      {convocatorias.datos?.length > 0 && (
        <ul className={`rejilla ${convocatorias.cargando ? 'actualizando' : ''}`}>
          {convocatorias.datos.map((convocatoria) => (
            <li key={convocatoria.proceso_id} className="tarjeta convocatoria">
              <p className="convocatoria__facultad">{convocatoria.facultad.nombre}</p>
              <h3>{convocatoria.nombre}</h3>
              <p className="convocatoria__carrera">{convocatoria.carrera.nombre}</p>

              <dl className="datos">
                <div>
                  <dt>Gestión</dt>
                  <dd>
                    {convocatoria.gestion}
                    {convocatoria.numero ? ` · N.º ${convocatoria.numero}` : ''}
                  </dd>
                </div>
                <div>
                  <dt>Postulación</dt>
                  <dd>
                    {convocatoria.fecha_cierre
                      ? `Hasta el ${formatearFecha(convocatoria.fecha_cierre)}`
                      : `Desde el ${formatearFecha(convocatoria.fecha_apertura)}`}
                  </dd>
                </div>
              </dl>

              <div className="convocatoria__pie">
                <span className="insignia">PPA mínimo {formatearPuntaje(convocatoria.ppa_minimo)}</span>
                {!usuario ? (
                  <Link to={`/registro?carrera=${convocatoria.carrera.id}`} className="enlace-accion">
                    Postular
                  </Link>
                ) : (
                  <Link to="/mi-cuenta" className="enlace-accion">
                    Postular
                  </Link>
                )}
              </div>
            </li>
          ))}
        </ul>
      )}
    </section>
  )
}

function SeccionPerfiles({
  busqueda,
  inicioPublico,
  perfiles,
  soloTop,
  setSoloTop,
  pagina,
  setPagina,
  verTodosPerfiles,
  setVerTodosPerfiles,
  filtros,
  hayFiltroCarrera,
}) {
  const titulo = busqueda ? 'Perfiles publicados' : 'Perfiles destacados'
  const lista = perfiles.datos?.data ?? []
  const hayMas = (perfiles.datos?.meta?.total ?? lista.length) > PREVIEW_PERFILES
  const listaVista = inicioPublico && !verTodosPerfiles && !hayFiltroCarrera ? lista.slice(0, PREVIEW_PERFILES) : lista

  return (
    <section
      className={`contenedor seccion${inicioPublico ? ' seccion--perfiles-destacados' : ''}`}
      aria-labelledby="titulo-perfiles"
      aria-busy={perfiles.cargando}
    >
      <div className="seccion__cabecera">
        <h2 id="titulo-perfiles">{titulo}</h2>
        {!inicioPublico && (
          <label className="interruptor">
            <input
              type="checkbox"
              checked={soloTop}
              onChange={(e) => {
                setSoloTop(e.target.checked)
                setPagina(1)
              }}
            />
            Solo los mejores de cada convocatoria
          </label>
        )}
      </div>
      <p className="seccion__descripcion">
        Candidatos que completaron el proceso y aceptaron publicar su perfil. Se muestran con un código para proteger su
        identidad. Las empresas pueden abrir el informe de evaluación (resultados y compatibilidad) sin ver nombre ni
        contacto.
      </p>

      {filtros}

      {perfiles.error && <ErrorCarga error={perfiles.error} onReintentar={perfiles.reintentar} />}

      {perfiles.datos === null && !perfiles.error && <Esqueleto cantidad={inicioPublico ? 3 : 2} />}

      {perfiles.datos?.data.length === 0 && (
        <div className={inicioPublico ? 'perfiles-destacados__vacio' : undefined}>
          <Vacio
            titulo={
              busqueda
                ? 'No se encontraron perfiles publicados'
                : hayFiltroCarrera
                  ? 'No hay perfiles publicados con estos filtros'
                  : inicioPublico
                    ? 'Pronto verás aquí perfiles destacados'
                    : 'Aún no hay perfiles publicados'
            }
          >
            {busqueda ? (
              'Prueba con otra carrera, facultad o código de candidato.'
            ) : hayFiltroCarrera ? (
              'Prueba con otra carrera o facultad.'
            ) : inicioPublico ? (
              <>
                <p>
                  Cuando se publiquen los resultados de una convocatoria y los egresados autoricen mostrar su perfil, sus
                  códigos aparecerán en esta sección para que las empresas consulten el informe sin ver datos de contacto.
                </p>
                <p>
                  <a href="#convocatorias" className="enlace-accion">
                    Ver convocatorias abiertas
                  </a>
                </p>
              </>
            ) : (
              'Los perfiles aparecen aquí cuando se publican los resultados de una convocatoria.'
            )}
          </Vacio>
        </div>
      )}

      {lista.length > 0 && inicioPublico && (
        <>
          <ul
            className={`rejilla-perfiles-destacados ${verTodosPerfiles ? 'rejilla-perfiles-destacados--completa' : ''} ${perfiles.cargando ? 'actualizando' : ''}`}
            data-cantidad={Math.min(listaVista.length, PREVIEW_PERFILES)}
          >
            {listaVista.map((perfil) => (
              <li key={`${perfil.codigo_candidato}-${perfil.gestion}-${perfil.posicion}`}>
                <TarjetaPerfilDestacado perfil={perfil} />
              </li>
            ))}
          </ul>

          {!verTodosPerfiles && hayMas && (
            <p className="perfiles-destacados__mas">
              <button
                type="button"
                className="boton boton--secundario"
                onClick={() => {
                  setVerTodosPerfiles(true)
                  setSoloTop(false)
                  setPagina(1)
                }}
              >
                Ver todos los perfiles
              </button>
            </p>
          )}

          {verTodosPerfiles && (
            <PaginacionPerfiles meta={perfiles.datos.meta} pagina={pagina} setPagina={setPagina} cargando={perfiles.cargando} />
          )}
        </>
      )}

      {lista.length > 0 && !inicioPublico && (
        <>
          <div className={`tabla-envoltura ${perfiles.cargando ? 'actualizando' : ''}`}>
            <table className="tabla">
              <thead>
                <tr>
                  <th scope="col">Candidato</th>
                  <th scope="col">Carrera</th>
                  <th scope="col">Egreso</th>
                  <th scope="col" className="numero">
                    Posición
                  </th>
                  <th scope="col" className="numero">
                    Puntaje
                  </th>
                  <th scope="col">Informe</th>
                </tr>
              </thead>
              <tbody>
                {lista.map((perfil) => (
                  <tr key={`${perfil.codigo_candidato}-${perfil.gestion}`}>
                    <td>
                      <span className="codigo">{perfil.codigo_candidato}</span>
                      {perfil.es_top && (
                        <span className="insignia insignia--top" title={perfil.carrera}>
                          {textoPuesto(perfil.posicion)}
                        </span>
                      )}
                    </td>
                    <td>
                      {perfil.carrera}
                      <span className="tabla__secundario">{perfil.facultad}</span>
                    </td>
                    <td>{perfil.anio_egreso}</td>
                    <td className="numero">{textoPuesto(perfil.posicion)}</td>
                    <td className="numero">{formatearPuntaje(perfil.puntaje_total)}</td>
                    <td>
                      <Link
                        to={`/perfiles/${encodeURIComponent(perfil.codigo_candidato)}/informe`}
                        className="enlace-accion"
                      >
                        Ver informe
                      </Link>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>

          {perfiles.datos.meta.last_page > 1 && (
            <PaginacionPerfiles meta={perfiles.datos.meta} pagina={pagina} setPagina={setPagina} cargando={perfiles.cargando} />
          )}
        </>
      )}
    </section>
  )
}

function TarjetaPerfilDestacado({ perfil }) {
  const primerPuesto = esPrimerPuesto(perfil)

  return (
    <article className={`tarjeta tarjeta-perfil-destacado${primerPuesto ? ' tarjeta-perfil-destacado--top' : ''}`}>
      <header className="tarjeta-perfil-destacado__cabecera">
        <p className="tarjeta-perfil-destacado__puntaje" aria-label={`Puntaje ${formatearPuntaje(perfil.puntaje_total)}`}>
          <span className="tarjeta-perfil-destacado__puntaje-valor">{formatearPuntaje(perfil.puntaje_total)}</span>
          <span className="tarjeta-perfil-destacado__puntaje-etiqueta">Puntaje</span>
        </p>
        <span
          className={primerPuesto ? 'insignia insignia--top tarjeta-perfil-destacado__puesto-insignia' : 'insignia tarjeta-perfil-destacado__puesto-insignia'}
        >
          {textoPuesto(perfil.posicion)}
        </span>
      </header>
      <p className="codigo tarjeta-perfil-destacado__codigo">{perfil.codigo_candidato}</p>
      <p className="tarjeta-perfil-destacado__carrera">{perfil.carrera}</p>
      <p className="tarjeta-perfil-destacado__meta">
        <span className="tarjeta-perfil-destacado__facultad">{perfil.facultad}</span>
        <span className="tarjeta-perfil-destacado__egreso">{textoEgreso(perfil.anio_egreso)}</span>
      </p>
      <p className="tarjeta-perfil-destacado__pie">
        <Link to={`/perfiles/${encodeURIComponent(perfil.codigo_candidato)}/informe`} className="boton boton--secundario boton--chico">
          Ver informe
        </Link>
      </p>
    </article>
  )
}

function PaginacionPerfiles({ meta, pagina, setPagina, cargando }) {
  if (!meta || meta.last_page <= 1) return null

  return (
    <nav className="paginacion" aria-label="Páginas de perfiles">
      <button
        type="button"
        className="boton boton--secundario boton--chico"
        disabled={pagina <= 1 || cargando}
        onClick={() => setPagina(pagina - 1)}
      >
        Anterior
      </button>
      <span>
        Página {meta.current_page} de {meta.last_page}
      </span>
      <button
        type="button"
        className="boton boton--secundario boton--chico"
        disabled={pagina >= meta.last_page || cargando}
        onClick={() => setPagina(pagina + 1)}
      >
        Siguiente
      </button>
    </nav>
  )
}

function PortadaBienvenida({ usuario }) {
  return (
    <>
      <section className="portada">
        <div className="contenedor portada__contenido">
          <p className="portada__antetitulo">Bolsa de talento para egresados</p>
          <h1>Tu primer paso profesional empieza aquí</h1>
          <p className="portada__texto">
            Postula a las convocatorias de tu carrera, demuestra lo que sabes y conecta con las empresas que buscan nuevos
            profesionales.
          </p>
          <div className="portada__acciones">
            {usuario ? (
              <Link to={inicioDe(usuario)} className="boton">
                {puedeEntrarAlPanel(usuario) ? 'Ir al panel' : 'Ir a mi cuenta'}
              </Link>
            ) : (
              <>
                <Link to="/registro" className="boton">
                  Registrarme como egresado
                </Link>
                <Link to="/iniciar-sesion" className="boton boton--secundario">
                  Iniciar sesión
                </Link>
              </>
            )}
            <a href="#convocatorias" className="boton boton--secundario">
              Ver convocatorias
            </a>
          </div>
        </div>
      </section>

      <section className="contenedor seccion" aria-labelledby="titulo-pasos-sesion">
        <h2 id="titulo-pasos-sesion">Cómo funciona</h2>
        <ol className="pasos">
          {PASOS_EGRESADO.map((paso, indice) => (
            <li key={paso.titulo} className="paso">
              <span className="paso__numero" aria-hidden="true">
                {indice + 1}
              </span>
              <h3>{paso.titulo}</h3>
              <p>{paso.texto}</p>
            </li>
          ))}
        </ol>
      </section>
    </>
  )
}