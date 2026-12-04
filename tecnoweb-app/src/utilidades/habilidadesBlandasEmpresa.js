/** Textos del paso empresa (sin API). Clave = codigo en catálogo. */
export const HABILIDADES_BLANDAS_EMPRESA = {
  ATENCION_EMOCIONAL: {
    descripcion: 'Conciencia de las propias emociones en el día a día.',
    polo_bajo: 'Poca atención a lo que siente.',
    polo_alto: 'Alta conciencia emocional.',
  },
  CLARIDAD_EMOCIONAL: {
    descripcion: 'Saber identificar y nombrar con claridad lo que siente.',
    polo_bajo: 'Dificultad para definir emociones.',
    polo_alto: 'Buen discernimiento emocional.',
  },
  REPARACION_EMOCIONAL: {
    descripcion: 'Regular el ánimo y recuperarse de estados negativos.',
    polo_bajo: 'Le cuesta calmarse o reponerse.',
    polo_alto: 'Se recupera y mantiene el equilibrio.',
  },
  COMUNICACION_ASERTIVA: {
    descripcion: 'Expresar ideas y límites con respeto y claridad.',
    polo_bajo: 'Evita decir lo que piensa o necesita.',
    polo_alto: 'Comunica con firmeza y empatía.',
  },
  TRABAJO_EN_EQUIPO: {
    descripcion: 'Colaborar, aportar y coordinarse con otras personas.',
    polo_bajo: 'Prefiere trabajar muy solo.',
    polo_alto: 'Colabora y suma al grupo.',
  },
  RESOLUCION_CONFLICTOS: {
    descripcion: 'Abordar desacuerdos de forma constructiva.',
    polo_bajo: 'Evita o escala los conflictos.',
    polo_alto: 'Negocia y busca acuerdos.',
  },
  ADAPTABILIDAD: {
    descripcion: 'Ajustarse a cambios, imprevistos y nuevas exigencias.',
    polo_bajo: 'Le cuesta salir de la rutina.',
    polo_alto: 'Flexible ante el cambio.',
  },
  LIDERAZGO_INICIATIVA: {
    descripcion: 'Tomar iniciativa y orientar al equipo cuando hace falta.',
    polo_bajo: 'Espera indicaciones constantes.',
    polo_alto: 'Propone, decide y moviliza.',
  },
}

export function metaHabilidadBlanda(codigo) {
  return HABILIDADES_BLANDAS_EMPRESA[codigo] ?? null
}