const TITULOS = {
  codigo: 'Código', posicion: 'Posición', postulacion: 'Postulación', publicacion: 'Publicación',
  recepcion: 'Recepción', minimo: 'Mínimo', maximo: 'Máximo', realizadas_sin_nota: 'Realizadas sin nota',
}

export function tituloColumna(clave) {
  return TITULOS[clave] ?? (clave[0].toUpperCase() + clave.slice(1).replaceAll('_', ' '))
}

export function mostrarDato(valor) {
  if (valor == null) return '—'
  if (typeof valor === 'number') return valor.toLocaleString('es-BO', { maximumFractionDigits: 2 })
  return valor
}

export async function crearArchivo(formato, titulo, detalle, filas) {
  const claves = Object.keys(filas[0])
  const cabecera = claves.map(tituloColumna)
  const datos = filas.map(fila => claves.map(clave => fila[clave]))
  if (formato === 'xlsx') {
    const { default: escribir } = await import('write-excel-file/universal-single-thread')
    const encabezados = cabecera.map(value => ({ value, fontWeight: 'bold', color: '#ffffff', backgroundColor: '#16446b' }))
    const columns = cabecera.map((texto, i) => ({
      width: Math.min(52, datos.reduce((max, fila) => Math.max(max, String(fila[i] ?? '').length), texto.length) + 4),
    }))
    return escribir([
      { sheet: 'Resultados', data: [encabezados, ...datos], columns, orientation: 'landscape' },
      { sheet: 'Consulta', data: [['Reporte', titulo], ['Filtros', detalle], ['Filas', filas.length]], columns: [{ width: 20 }, { width: 100 }] },
    ]).toBlob()
  }

  const [{ jsPDF }, { autoTable }] = await Promise.all([import('jspdf'), import('jspdf-autotable')])
  const pdf = new jsPDF({ orientation: 'landscape', format: 'a4' })
  pdf.setTextColor('#16446b').setFontSize(16).text(titulo, 12, 14)
  const informacion = pdf.setFontSize(9).splitTextToSize(detalle, 270)
  pdf.text(informacion, 12, 21)
  autoTable(pdf, {
    head: [cabecera], body: datos.map(fila => fila.map(mostrarDato)),
    startY: 24 + informacion.length * 4,
    margin: { left: 12, right: 12, bottom: 15 },
    styles: { fontSize: 8, cellPadding: 2 },
    headStyles: { fillColor: '#16446b' },
    rowPageBreak: 'avoid',
    didDrawPage: ({ pageNumber }) => {
      pdf.setFontSize(8).setTextColor('#41566a').text(`Talento UAGRM   ·   ${filas.length} filas   ·   Página ${pageNumber}`, 12, 202)
    },
  })
  return pdf.output('blob')
}

export function descargar(blob, nombre) {
  const url = URL.createObjectURL(blob)
  const enlace = document.createElement('a')
  enlace.href = url
  enlace.download = nombre
  enlace.click()
  setTimeout(() => URL.revokeObjectURL(url), 60000)
}

export function imprimirReporte(titulo, detalle, filas) {
  const marco = document.createElement('iframe')
  marco.style.cssText = 'position:fixed;width:0;height:0;border:0;'
  document.body.append(marco)
  const doc = marco.contentDocument
  doc.title = titulo
  const estilo = doc.createElement('style')
  estilo.textContent = `
    @page { size: A4 landscape; margin: 12mm; }
    body { font: 10pt Arial; color: #143651; }
    table { border-collapse: collapse; width: 100%; font-size: 9pt; }
    th, td { text-align: left; border: 1px solid #b8c6d0; padding: 5px; overflow-wrap: anywhere; }
    tr { break-inside: avoid; }
  `
  doc.head.append(estilo)
  const agregar = (padre, tipo, texto) => {
    const elemento = doc.createElement(tipo)
    elemento.textContent = texto
    padre.append(elemento)
    return elemento
  }
  agregar(doc.body, 'h1', titulo)
  agregar(doc.body, 'p', detalle)
  const tabla = agregar(doc.body, 'table', '')
  const cabecera = tabla.createTHead().insertRow()
  const claves = Object.keys(filas[0])
  claves.forEach(clave => agregar(cabecera, 'th', tituloColumna(clave)))
  const cuerpo = tabla.createTBody()
  for (const fila of filas) {
    const tr = cuerpo.insertRow()
    claves.forEach(clave => agregar(tr, 'td', mostrarDato(fila[clave])))
  }
  marco.contentWindow.onafterprint = () => marco.remove()
  marco.contentWindow.print()
}
