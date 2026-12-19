import { lazy, Suspense } from 'react'
import { BrowserRouter, Link, Route, createRoutesFromElements, matchRoutes, useLocation, useRoutes } from 'react-router'
import Encabezado from './componentes/Encabezado.jsx'
import PiePagina from './componentes/PiePagina.jsx'
import Bienvenida from './paginas/Bienvenida.jsx'
import PerfilPublicoInforme from './paginas/PerfilPublicoInforme.jsx'
import DetallePostulacion from './paginas/DetallePostulacion.jsx'
import IniciarSesion from './paginas/IniciarSesion.jsx'
import MiCuenta from './paginas/MiCuenta.jsx'
import RendirTest from './paginas/RendirTest.jsx'
import Carreras from './paginas/panel/Carreras.jsx'
import Convocatorias from './paginas/panel/Convocatorias.jsx'
import Facultades from './paginas/panel/Facultades.jsx'
import PanelLayout, { InicioPanel } from './paginas/panel/PanelLayout.jsx'
import BancoEvaluaciones from './paginas/panel/BancoEvaluaciones.jsx'
import Bitacora from './paginas/panel/Bitacora.jsx'
import Informes from './paginas/panel/Informes.jsx'
import Postulaciones from './paginas/panel/Postulaciones.jsx'
import Usuarios from './paginas/panel/Usuarios.jsx'
import RolesPermisos from './paginas/panel/RolesPermisos.jsx'
import Registro from './paginas/Registro.jsx'
import RegistroEmpresa from './paginas/RegistroEmpresa.jsx'
import CandidatosEmpresa from './paginas/empresa/CandidatosEmpresa.jsx'
import CompletarSolicitudEmpresa from './paginas/empresa/CompletarSolicitudEmpresa.jsx'
import PagoEmpresa from './paginas/empresa/PagoEmpresa.jsx'
import DetalleSolicitudEmpresa from './paginas/empresa/DetalleSolicitudEmpresa.jsx'
import PanelEmpresa from './paginas/PanelEmpresa.jsx'
import InformeEmpresa from './paginas/InformeEmpresa.jsx'
import SolicitudesEmpresa from './paginas/panel/SolicitudesEmpresa.jsx'
import { SesionProvider } from './sesion/SesionContext.jsx'
import { rutaParaRegistroVisita } from './utilidades/rutaVisitas.js'

const Estadisticas = lazy(() => import('./paginas/panel/Estadisticas.jsx'))

function NoEncontrada() {
  return (
    <div className="contenedor seccion">
      <h1 className="titulo-pagina">Página no encontrada</h1>
      <p><Link to="/">Volver al inicio</Link></p>
    </div>
  )
}

const rutas = createRoutesFromElements(
  <>
    <Route path="/" element={<Bienvenida />} />
    <Route path="/perfiles/:codigo/informe" element={<PerfilPublicoInforme />} />
    <Route path="/iniciar-sesion" element={<IniciarSesion />} />
    <Route path="/registro" element={<Registro />} />
    <Route path="/empresa/registro" element={<RegistroEmpresa />} />
    <Route path="/empresa" element={<PanelEmpresa />} />
    <Route path="/empresa/solicitudes/:procesoId" element={<DetalleSolicitudEmpresa />} />
    <Route path="/empresa/solicitudes/:procesoId/pago" element={<PagoEmpresa />} />
    <Route path="/empresa/solicitudes/:procesoId/completar" element={<CompletarSolicitudEmpresa />} />
    <Route path="/empresa/solicitudes/:procesoId/candidatos" element={<CandidatosEmpresa />} />
    <Route path="/empresa/informes/:id" element={<InformeEmpresa />} />
    <Route path="/mi-cuenta" element={<MiCuenta />} />
    <Route path="/postulaciones/:id" element={<DetallePostulacion />} />
    <Route path="/postulaciones/:id/test" element={<RendirTest />} />
    <Route path="/panel" element={<PanelLayout />}>
      <Route index element={<InicioPanel />} />
      <Route path="facultades" element={<Facultades />} />
      <Route path="carreras" element={<Carreras />} />
      <Route path="convocatorias" element={<Convocatorias />} />
      <Route path="preguntas" element={<BancoEvaluaciones />} />
      <Route path="informes" element={<Informes />} />
      <Route path="postulaciones" element={<Postulaciones />} />
      <Route path="solicitudes-empresa" element={<SolicitudesEmpresa />} />
      <Route path="postulaciones/:id" element={<DetallePostulacion />} />
      <Route path="usuarios" element={<Usuarios />} />
      <Route path="roles-permisos" element={<RolesPermisos />} />
      <Route path="bitacora" element={<Bitacora />} />
      <Route path="estadisticas" element={
        <Suspense fallback={<p role="status">Cargando estadísticas…</p>}>
          <Estadisticas />
        </Suspense>
      } />
    </Route>
    <Route path="*" element={<NoEncontrada />} />
  </>,
)

function ContenidoApp() {
  const { pathname } = useLocation()
  const contenido = useRoutes(rutas)
  const coincidencias = matchRoutes(rutas, pathname) ?? []
  const es404 = coincidencias.some(({ route }) => route.path === '*')
  const ruta = es404 ? '/404' : rutaParaRegistroVisita(coincidencias, pathname)
  const pagina = pathname.toLowerCase().replace(/\/+$/, '') || '/'

  return (
    <div className="app-shell">
      <Encabezado />
      <main className="app-shell__principal">{contenido}</main>
      <PiePagina key={pagina} ruta={ruta} />
    </div>
  )
}

export default function App() {
  return (
    <BrowserRouter basename={import.meta.env.BASE_URL.replace(/\/$/, '') || '/'}>
      <SesionProvider>
        <ContenidoApp />
      </SesionProvider>
    </BrowserRouter>
  )
}
