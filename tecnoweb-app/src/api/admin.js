import { pedir } from './cliente.js'

export async function obtenerFacultadesAdmin() {
  return (await pedir('/admin/facultades')).data
}

export async function crearFacultad(datos) {
  return (await pedir('/admin/facultades', { metodo: 'POST', cuerpo: datos })).data
}

export async function actualizarFacultad(id, datos) {
  return (await pedir(`/admin/facultades/${id}`, { metodo: 'PUT', cuerpo: datos })).data
}

export async function eliminarFacultad(id) {
  return pedir(`/admin/facultades/${id}`, { metodo: 'DELETE' })
}

export async function obtenerCarrerasAdmin(filtros) {
  return (await pedir('/admin/carreras', { parametros: filtros })).data
}

export async function crearCarrera(datos) {
  return (await pedir('/admin/carreras', { metodo: 'POST', cuerpo: datos })).data
}

export async function actualizarCarrera(id, datos) {
  return (await pedir(`/admin/carreras/${id}`, { metodo: 'PUT', cuerpo: datos })).data
}

export async function eliminarCarrera(id) {
  return pedir(`/admin/carreras/${id}`, { metodo: 'DELETE' })
}

export async function obtenerUsuariosAdmin(filtros) {
  return pedir('/admin/usuarios', { parametros: filtros })
}

export async function crearUsuarioAdmin(datos) {
  return (await pedir('/admin/usuarios', { metodo: 'POST', cuerpo: datos })).data
}

export async function actualizarUsuarioAdmin(id, datos) {
  return (await pedir(`/admin/usuarios/${id}`, { metodo: 'PUT', cuerpo: datos })).data
}

export async function obtenerRolesPermisosAdmin() {
  return (await pedir('/admin/roles-permisos')).data
}

export function obtenerBitacoraAdmin(filtros) {
  return pedir('/admin/bitacora', { parametros: filtros })
}

export async function obtenerCatalogoReportes() {
  return (await pedir('/admin/reportes')).data
}

export async function consultarReporte({ codigo, ...parametros }) {
  return (await pedir(`/admin/reportes/${codigo}`, { parametros })).data
}

export async function obtenerEstadisticasAdmin(filtros) {
  return (await pedir('/admin/estadisticas', { parametros: filtros })).data
}

export async function crearRolAdmin(datos) {
  return (await pedir('/admin/roles', { metodo: 'POST', cuerpo: datos })).data
}

export async function actualizarPermisosRolAdmin(rolId, permisosIds) {
  return (await pedir(`/admin/roles/${rolId}/permisos`, {
    metodo: 'PUT',
    cuerpo: { permisos_ids: permisosIds },
  })).data
}

export async function obtenerConvocatoriasAdmin(filtros) {
  return (await pedir('/admin/convocatorias', { parametros: filtros })).data
}

export async function obtenerConvocatoriaAdmin(id) {
  return (await pedir(`/admin/convocatorias/${id}`)).data
}

export async function crearConvocatoriaAdmin(datos) {
  return (await pedir('/admin/convocatorias', { metodo: 'POST', cuerpo: datos })).data
}

export async function actualizarConvocatoriaAdmin(id, datos) {
  return (await pedir(`/admin/convocatorias/${id}`, { metodo: 'PUT', cuerpo: datos })).data
}

export async function eliminarConvocatoriaAdmin(id) {
  return (await pedir(`/admin/convocatorias/${id}`, { metodo: 'DELETE' }))
}

// Banco de Preguntas y Pruebas Psicotécnicas
export async function obtenerCatalogoPruebasAdmin() {
  return (await pedir('/admin/banco-preguntas/catalogo')).data
}

export async function obtenerJerarquiaBanco() {
  return (await pedir('/admin/banco-preguntas/jerarquia')).data
}

export async function crearLibroAdmin(datos) {
  return (await pedir('/admin/pruebas', { metodo: 'POST', cuerpo: datos })).data
}

export async function actualizarLibroAdmin(id, datos) {
  return (await pedir(`/admin/pruebas/${id}`, { metodo: 'PATCH', cuerpo: datos })).data
}

export async function actualizarTiempoFamilia(familia, datos) {
  const cuerpo = typeof datos === 'object' && datos !== null
    ? datos
    : { tiempo_pregunta_seg: datos }
  return (await pedir(`/admin/familias/${familia}/tiempo`, {
    metodo: 'PATCH',
    cuerpo,
  })).data
}

export async function actualizarConfiguracionPruebaAdmin(pruebaId, datos) {
  return (await pedir(`/admin/banco-preguntas/pruebas/${pruebaId}`, {
    metodo: 'PUT',
    cuerpo: datos,
  })).data
}

export async function obtenerPreguntasAdmin(filtros) {
  return await pedir('/admin/preguntas', { parametros: filtros })
}

export async function subirImagenPreguntaAdmin(archivo) {
  const formData = new FormData()
  formData.append('imagen', archivo)
  return (await pedir('/admin/preguntas/imagen', {
    metodo: 'POST',
    cuerpo: formData,
  })).data
}

export async function obtenerPreguntaAdmin(id) {
  return (await pedir(`/admin/preguntas/${id}`)).data
}

export async function crearPreguntaAdmin(datos) {
  return (await pedir('/admin/preguntas', { metodo: 'POST', cuerpo: datos }))
}

export async function actualizarPreguntaAdmin(id, datos) {
  return (await pedir(`/admin/preguntas/${id}`, { metodo: 'PUT', cuerpo: datos }))
}

export async function eliminarPreguntaAdmin(id) {
  return (await pedir(`/admin/preguntas/${id}`, { metodo: 'DELETE' }))
}

export async function obtenerPerfilIdeal(procesoId) {
  return (await pedir(`/admin/procesos/${procesoId}/perfil-ideal`)).data
}

export async function actualizarPerfilIdeal(procesoId, datos) {
  return (await pedir(`/admin/procesos/${procesoId}/perfil-ideal`, {
    metodo: 'PUT',
    cuerpo: datos,
  })).data
}


