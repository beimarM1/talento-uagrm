import { ArrowRight } from 'lucide-react'
import { useEffect, useState } from 'react'
import { Link } from 'react-router'
import { registrarVisita } from '../api/visitas.js'
import { useSesion } from '../sesion/SesionContext.jsx'
import { esEmpresa, puedeEntrarAlPanel } from '../utilidades/roles.js'

const formatoVisitas = new Intl.NumberFormat('es-BO')
const ANIO = new Date().getFullYear()

function crearClaveVisita() {
  if (crypto.randomUUID) return crypto.randomUUID()

  const bytes = crypto.getRandomValues(new Uint8Array(16))
  bytes[6] = (bytes[6] & 0x0f) | 0x40
  bytes[8] = (bytes[8] & 0x3f) | 0x80
  const hexadecimal = Array.from(bytes, (byte) => byte.toString(16).padStart(2, '0')).join('')

  return hexadecimal.replace(/^(\w{8})(\w{4})(\w{4})(\w{4})(\w{12})$/, '$1-$2-$3-$4-$5')
}

export default function PiePagina({ ruta }) {
  const { usuario, cargando } = useSesion()
  const [claveVisita] = useState(crearClaveVisita)
  const [visitas, setVisitas] = useState(null)
  const [error, setError] = useState(false)
  const [intento, setIntento] = useState(0)

  const enlaceAcceso = (() => {
    if (!usuario) return { to: '/iniciar-sesion', texto: 'Iniciar sesión' }
    if (puedeEntrarAlPanel(usuario)) return { to: '/panel', texto: 'Ir al panel' }
    if (esEmpresa(usuario)) return { to: '/empresa', texto: 'Panel empresa' }
    return { to: '/mi-cuenta', texto: 'Mi cuenta' }
  })()

  useEffect(() => {
    if (cargando) return undefined

    let vigente = true
    const temporizador = window.setTimeout(() => {
      registrarVisita(ruta, claveVisita)
        .then((total) => vigente && setVisitas(total))
        .catch(() => vigente && setError(true))
    }, 150)

    return () => {
      vigente = false
      window.clearTimeout(temporizador)
    }
  }, [ruta, claveVisita, cargando, intento])

  function reintentar() {
    setError(false)
    setIntento((anterior) => anterior + 1)
  }

  const total = visitas === null ? '…' : formatoVisitas.format(visitas)

  if (usuario && !cargando) {
    return (
      <footer className="pie pie--sesion">
        <div className="contenedor pie__minimo">
          <p className="pie__creditos">
            © {ANIO} Tecnoweb Talento — UAGRM · Empresa Junior (FCEE) · Desarrollado por Grupo 18 SA · INF513
          </p>
          <div className="pie__visitas" role="status">
            <span>
              Visitas: {error ? 'no disponibles' : <strong>{total}</strong>}
            </span>
            {error && (
              <button
                type="button"
                className="boton boton--secundario boton--chico pie__reintentar"
                onClick={reintentar}
              >
                Reintentar
              </button>
            )}
          </div>
        </div>
      </footer>
    )
  }

  return (
    <footer className="pie">
      <div className="contenedor pie__rejilla">
        <section className="pie__bloque pie__bloque--marca" aria-labelledby="pie-marca">
          <div className="pie__marca-fila">
            <span className="pie__simbolo" aria-hidden="true">
              T
            </span>
            <div>
              <p id="pie-marca" className="pie__titulo">
                Tecnoweb Talento — Grupo 18 SA
              </p>
              <p className="pie__subtitulo">
                Sistema vía Web de selección de personal y vinculación laboral, orientado a la Empresa Junior de
                Administración de Empresas (FCEE–UAGRM).
              </p>
            </div>
          </div>
        </section>

        <nav className="pie__bloque" aria-labelledby="pie-nav">
          <h2 id="pie-nav" className="pie__encabezado">
            Navegación
          </h2>
          <ul className="pie__lista">
            <li>
              <Link to="/">Inicio</Link>
            </li>
            <li>
              <Link to="/registro">Registro egresado</Link>
            </li>
            <li>
              <Link to="/empresa/registro">Registro empresa</Link>
            </li>
            <li>
              <Link to="/iniciar-sesion">Iniciar sesión</Link>
            </li>
          </ul>
        </nav>

        <section className="pie__bloque" aria-labelledby="pie-proyecto">
          <h2 id="pie-proyecto" className="pie__encabezado">
            Proyecto académico
          </h2>
          <p className="pie__texto">
            Materia Tecnología Web (INF513), Grupo SA. Desarrollo: FICCT–UAGRM.
          </p>
          <p className="pie__texto pie__texto--suave">
            Empresa Junior — Carrera de Administración de Empresas, FCEE.
          </p>
        </section>

        <section className="pie__bloque" aria-labelledby="pie-acceso">
          <h2 id="pie-acceso" className="pie__encabezado">
            Acceso a la plataforma
          </h2>
          <Link to={enlaceAcceso.to} className="pie__cta">
            {enlaceAcceso.texto}
            <ArrowRight size={18} aria-hidden="true" />
          </Link>
          <div className="pie__visitas" role="status">
            <span>Visitas a esta página: {error ? 'No disponibles' : <strong>{total}</strong>}</span>
            {error && (
              <button type="button" className="boton boton--secundario boton--chico pie__reintentar" onClick={reintentar}>
                Reintentar
              </button>
            )}
          </div>
        </section>
      </div>

      <div className="pie__barra">
        <div className="contenedor pie__barra-contenido">
          <p>© {ANIO} Tecnoweb Talento — UAGRM. Empresa Junior (FCEE).</p>
          <p>Desarrollado por Grupo 18 SA · Tecnología Web INF513</p>
        </div>
      </div>
    </footer>
  )
}