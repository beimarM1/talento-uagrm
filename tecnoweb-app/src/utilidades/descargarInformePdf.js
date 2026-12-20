import { descargar } from './exportarReporte.js'

const ANCHO_A4 = 210
const ALTO_A4 = 297
const MARGEN = 8

function nombreArchivo(codigo) {
  const limpio = String(codigo ?? 'informe').replace(/[^\w.-]+/g, '-')
  return `informe-${limpio}.pdf`
}

function prepararClon(documentoClonado, hoja, ancho) {
  documentoClonado.documentElement.removeAttribute('data-tema')
  documentoClonado.documentElement.removeAttribute('data-contraste')
  documentoClonado.body.style.background = '#ffffff'
  hoja.querySelector('.informe-ejecutivo__acciones')?.remove()
  hoja.style.width = `${ancho}px`
  hoja.style.maxWidth = 'none'
  hoja.style.boxShadow = 'none'
  hoja.style.background = '#ffffff'
  hoja.querySelectorAll('.informe-ejecutivo__grafico-scroll, .blandas-informe__marco').forEach((nodo) => {
    nodo.style.overflow = 'visible'
    nodo.style.maxWidth = 'none'
  })
}

function anchoCaptura(hoja) {
  const svg = hoja.querySelector('.informe-ejecutivo__svg--nominal, .informe-ejecutivo__svg')
  const anchoGrafico = svg ? Math.ceil(svg.getBoundingClientRect().width) : 0
  return Math.max(hoja.scrollWidth, hoja.offsetWidth, anchoGrafico + 96, 860)
}

function recorte(canvas, yInicio, yFin) {
  const alto = Math.max(1, Math.round(yFin - yInicio))
  const segmento = document.createElement('canvas')
  segmento.width = canvas.width
  segmento.height = alto
  const contexto = segmento.getContext('2d')
  contexto.fillStyle = '#ffffff'
  contexto.fillRect(0, 0, segmento.width, segmento.height)
  contexto.drawImage(canvas, 0, yInicio, canvas.width, alto, 0, 0, canvas.width, alto)
  return segmento
}

function bloquesProtegidos(hoja) {
  const topHoja = hoja.getBoundingClientRect().top
  return ['.informe-pruebas__item', '.informe-ejecutivo__grafico', '.blandas-informe']
    .flatMap((selector) => [...hoja.querySelectorAll(selector)])
    .map((nodo) => {
      const caja = nodo.getBoundingClientRect()
      const svg = nodo.querySelector('svg')
      const cajaSvg = svg?.getBoundingClientRect()
      const bottom = Math.max(caja.bottom, cajaSvg?.bottom ?? caja.bottom)
      return { top: caja.top - topHoja, bottom: bottom - topHoja }
    })
    .filter((bloque) => bloque.bottom > bloque.top)
}

function cortesDePagina(canvas, altoPagina, bloques) {
  const cortes = []
  let inicio = 0

  while (inicio < canvas.height - 1) {
    const limite = Math.min(canvas.height, inicio + altoPagina)
    if (limite >= canvas.height) {
      cortes.push(canvas.height)
      break
    }

    let corte = limite
    for (const bloque of bloques) {
      const altoBloque = bloque.bottom - bloque.top
      if (bloque.top > inicio + 8 && bloque.top < limite && bloque.bottom > limite && altoBloque <= altoPagina) {
        corte = Math.min(corte, Math.round(bloque.top))
      }
    }

    if (corte <= inicio + 8) corte = limite
    cortes.push(corte)
    inicio = corte
  }

  return cortes
}

function agregarSegmento(pdf, canvas, yInicio, yFin, anchoUtil, altoUtil, primeraPagina) {
  const segmento = recorte(canvas, yInicio, yFin)
  const imagen = segmento.toDataURL('image/jpeg', 0.92)
  const altoMm = (segmento.height * anchoUtil) / canvas.width
  let restante = altoMm
  let desplazamiento = 0
  let primera = primeraPagina

  while (restante > 0.5) {
    if (!primera) pdf.addPage()
    pdf.addImage(imagen, 'JPEG', MARGEN, MARGEN - desplazamiento, anchoUtil, altoMm)
    primera = false
    desplazamiento += altoUtil
    restante -= altoUtil
  }

  return false
}

export async function descargarInformePdf(hoja, codigo) {
  if (!hoja) {
    throw new Error('No se encontró la hoja del informe.')
  }

  const [{ default: html2canvas }, { jsPDF }] = await Promise.all([
    import('html2canvas-pro'),
    import('jspdf'),
  ])

  const acciones = hoja.querySelector('.informe-ejecutivo__acciones')
  const displayAcciones = acciones?.style.display
  if (acciones) acciones.style.display = 'none'

  try {
    const ancho = anchoCaptura(hoja)
    let bloques = []
    let altoClon = 1
    const canvas = await html2canvas(hoja, {
      scale: 2,
      backgroundColor: '#ffffff',
      useCORS: true,
      logging: false,
      windowWidth: ancho + 48,
      onclone: (documentoClonado, clon) => {
        prepararClon(documentoClonado, clon, ancho)
        bloques = bloquesProtegidos(clon)
        altoClon = Math.max(clon.scrollHeight, clon.offsetHeight, 1)
      },
    })

    const pdf = new jsPDF({ orientation: 'portrait', unit: 'mm', format: 'a4' })
    const anchoUtil = ANCHO_A4 - MARGEN * 2
    const altoUtil = ALTO_A4 - MARGEN * 2
    const escala = canvas.height / altoClon
    const altoPagina = Math.max(1, Math.round((altoUtil * canvas.width) / anchoUtil))
    const bloquesCanvas = bloques.map((bloque) => ({
      top: bloque.top * escala,
      bottom: bloque.bottom * escala,
    }))
    const cortes = cortesDePagina(canvas, altoPagina, bloquesCanvas)

    let primera = true
    let inicio = 0
    for (const corte of cortes) {
      primera = agregarSegmento(pdf, canvas, inicio, corte, anchoUtil, altoUtil, primera)
      inicio = corte
    }

    descargar(pdf.output('blob'), nombreArchivo(codigo))
  } finally {
    if (acciones) acciones.style.display = displayAcciones ?? ''
  }
}
