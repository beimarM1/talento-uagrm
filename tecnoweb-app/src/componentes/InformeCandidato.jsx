import { useConsulta } from '../utilidades/useConsulta.js'
import { obtenerInformePostulacion } from '../api/evaluador.js'
import { ErrorCarga, Esqueleto } from './Estado.jsx'
import InformeEjecutivo from './InformeEjecutivo.jsx'

export default function InformeCandidato({
  postulacionId,
  consultar = obtenerInformePostulacion,
  acciones,
}) {
  const consulta = useConsulta(consultar, postulacionId)
  const informe = consulta.datos

  if (consulta.error) {
    return <ErrorCarga error={consulta.error} onReintentar={consulta.reintentar} />
  }

  if (consulta.cargando || !informe) {
    return <Esqueleto cantidad={3} />
  }

  const personalidad = (informe.perfil_personalidad ?? []).map((fila) => ({
    ...fila,
    esten_real: fila.esten_real,
    esten_ideal: fila.esten_ideal,
  }))
  const modoAnonimo = Boolean(informe.publico)

  return (
    <section className="informe" aria-labelledby={modoAnonimo ? 'titulo-evaluacion-candidato' : 'titulo-informe'}>
      {acciones?.(informe)}
      <InformeEjecutivo
        ejecutivo={informe.informe_ejecutivo}
        perfilPersonalidad={personalidad}
        compatibilidad={informe.porcentaje_compatibilidad_global}
        aproximacionPersonalidad={informe.porcentaje_aproximacion_personalidad}
        completitud={informe.completitud}
        formularioBlandas={informe.formulario_habilidades_blandas}
        pruebasRendidas={informe.pruebas_rendidas}
        modoAnonimo={modoAnonimo}
      />
    </section>
  )
}
