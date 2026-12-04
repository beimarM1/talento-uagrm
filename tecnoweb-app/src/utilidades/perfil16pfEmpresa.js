/** Textos y agrupación del paso 16PF (empresa), alineados al informe y al mockup de UX. */
export const FACTORES_16PF = [
  { factor: 'A', nombre: 'Sociabilidad', polo_bajo: 'Reservado, independiente', polo_alto: 'Sociable, participativo', orden: 1 },
  { factor: 'B', nombre: 'Capacidad escolar', polo_bajo: 'Pensamiento concreto', polo_alto: 'Razonamiento abstracto', orden: 2 },
  { factor: 'C', nombre: 'Estabilidad emocional', polo_bajo: 'Afectado por sentimientos', polo_alto: 'Emocionalmente estable', orden: 3 },
  { factor: 'E', nombre: 'Dominancia', polo_bajo: 'Sumiso, obediente', polo_alto: 'Dominante, autoritario', orden: 4 },
  { factor: 'F', nombre: 'Animación', polo_bajo: 'Serio, prudente', polo_alto: 'Entusiasta, animado', orden: 5 },
  { factor: 'G', nombre: 'Atención a las normas', polo_bajo: 'Inconformista', polo_alto: 'Respetuoso de las normas', orden: 6 },
  { factor: 'H', nombre: 'Atrevimiento', polo_bajo: 'Tímido, cohibido', polo_alto: 'Emprendedor, aventurero', orden: 7 },
  { factor: 'I', nombre: 'Sensibilidad', polo_bajo: 'Sensible, empático', polo_alto: 'Racional, pragmático', orden: 8 },
  { factor: 'L', nombre: 'Vigilancia', polo_bajo: 'Confiado, despreocupado', polo_alto: 'Vigilante, suspicaz', orden: 9 },
  { factor: 'M', nombre: 'Abstracción', polo_bajo: 'Práctico, realista', polo_alto: 'Imaginativo, creativo', orden: 10 },
  { factor: 'N', nombre: 'Privacidad', polo_bajo: 'Abierto, espontáneo', polo_alto: 'Privado, reservado', orden: 11 },
  { factor: 'O', nombre: 'Aprensión', polo_bajo: 'Seguro, despreocupado', polo_alto: 'Aprensivo, preocupado', orden: 12 },
  { factor: 'Q1', nombre: 'Apertura al cambio', polo_bajo: 'Tradicional, conservador', polo_alto: 'Innovador, abierto al cambio', orden: 13 },
  { factor: 'Q2', nombre: 'Autosuficiencia', polo_bajo: 'Dependiente', polo_alto: 'Autosuficiente, prefiere actuar solo', orden: 14 },
  { factor: 'Q3', nombre: 'Perfeccionismo', polo_bajo: 'Flexible, tolerante con el desorden', polo_alto: 'Organizado, perfeccionista', orden: 15 },
  { factor: 'Q4', nombre: 'Tensión', polo_bajo: 'Relajado, tranquilo', polo_alto: 'Tenso, presionado', orden: 16 },
]

const porFactor = Object.fromEntries(FACTORES_16PF.map((f) => [f.factor, f]))

export const BLOQUES_16PF_EMPRESA = [
  {
    titulo: 'Relación con otras personas',
    factores: ['A', 'F', 'H', 'N', 'Q2'],
  },
  {
    titulo: 'Emociones y tensión',
    factores: ['C', 'O', 'Q4'],
  },
  {
    titulo: 'Liderazgo, normas y cambios',
    factores: ['E', 'G', 'L', 'Q3'],
  },
  {
    titulo: 'Estilo de pensamiento',
    factores: ['B', 'M', 'I', 'Q1'],
  },
]

export function metaFactor16Pf(codigoFactor) {
  return porFactor[codigoFactor] ?? null
}

export function posicionBurbujaSlider(valor) {
  const acotado = Math.max(1, Math.min(10, Number(valor) || 5))
  return `${((acotado - 1) / 9) * 100}%`
}