// Extrae el texto de un PDF, DOCX o TXT en el navegador. El archivo no sale del equipo.
const base = new URL('.', import.meta.url), FALLO = codigo => Object.assign(new Error(codigo), { codigo });
const SECCION = /^(?:\d+(?:\.\d+)*\.?\s+|[IVX]+\.\s+)?(abstract|summary|introduction|background|literature review|theoretical framework|(?:materials and |research )?methods?|methodology|(?:results|findings)(?: and discussion)?|(?:general )?discussion(?: and conclusions?)?|limitations|conclusions?|riassunto|sommario|introduzione|premessa|quadro teorico|(?:materiali e )?metod(?:o|i|ologia)|risultati(?: e discussione)?|discussione|limiti|conclusioni?|ringraziamenti|appendice|acknowledg(?:e)?ments?|appendix)\.?:?$/i;
const REFERENCIAS = /^(?:##\s*)?(?:\d+\.?\s*)?(references|bibliography|works cited|literature cited|reference list|bibliografia|riferimenti(?: bibliografici)?|opere citate)\.?:?$/i;

export async function leer(archivo, avance = () => {}) {
  const n = archivo.name.toLowerCase();
  const r = n.endsWith('.pdf') || archivo.type === 'application/pdf' ? await pdf(archivo, avance) : n.endsWith('.docx') ? await docx(archivo) : n.endsWith('.txt') || archivo.type === 'text/plain' ? await txt(archivo) : null;
  if (!r) throw FALLO('tipo');
  // La lista final de obras citadas se separa del texto.
  const k = r.parrafos.findLastIndex ? r.parrafos.findLastIndex(p => REFERENCIAS.test(p)) : r.parrafos.map(p => REFERENCIAS.test(p)).lastIndexOf(true);
  const refs = k > 0 ? r.parrafos.splice(k).slice(1) : [];
  return { titulo: r.titulo || archivo.name.replace(/\.[^.]+$/, '').replace(/[_-]+/g, ' '), autor: r.autor || '', tablas: r.tablas || 0, notas: r.notas || 0, cuerpo: r.parrafos.join('\n\n'), bibliografia: refs.map(p => p.replace(/^## /, '')).join('\n') };
}

async function txt(a) {
  const b = await a.arrayBuffer(); let s;
  try { s = new TextDecoder('utf-8', { fatal: true }).decode(b); } catch { s = new TextDecoder('windows-1252').decode(b); }
  return { parrafos: [s] }; // El servidor une las líneas cortadas.
}

async function docx(a) {
  const { unzipSync, strFromU8 } = await import(new URL('pdf/fflate.js', base));
  let z; try { z = unzipSync(new Uint8Array(await a.arrayBuffer()), { filter: f => ['word/document.xml', 'docProps/core.xml', 'word/styles.xml'].includes(f.name) && f.originalSize < 6e7 }); } catch { throw FALLO('mal'); }
  if (!z['word/document.xml']) throw FALLO('mal');
  const xml = k => z[k] && new DOMParser().parseFromString(strFromU8(z[k]), 'application/xml'), W = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';
  const doc = xml('word/document.xml'), est = xml('word/styles.xml'), core = xml('docProps/core.xml'), titulos = new Set();
  const val = (e, n) => e?.getAttributeNS(W, n) || '';
  if (est) for (const s of est.getElementsByTagNameNS(W, 'style')) if (/^(heading|título|title)\s*\d*/i.test(val(s.getElementsByTagNameNS(W, 'name')[0], 'val'))) titulos.add(val(s, 'styleId'));
  const p = []; let titulo = '';
  const dentro = (e, n) => { for (let x = e.parentNode; x; x = x.parentNode) if (x.localName === n) return true; return false; };
  for (const e of doc.getElementsByTagNameNS(W, 'p')) {
    if (dentro(e, 'tbl') || dentro(e, 'txbxContent')) continue;
    let s = ''; for (const t of e.getElementsByTagName('*')) if (t.namespaceURI === W) { if (t.localName === 't' && !dentro(t, 'del')) s += t.textContent; else if (t.localName === 'tab' && t.parentNode.localName === 'r' || t.localName === 'br') s += ' '; }
    s = s.replace(/\s+/g, ' ').trim(); if (!s) continue;
    const est1 = val(e.getElementsByTagNameNS(W, 'pStyle')[0], 'val');
    if (!titulo && !p.length && /^(title|t[ií]tulo|puesto)$/i.test(est1)) { titulo = s; continue; }
    p.push((titulos.has(est1) || SECCION.test(s)) && s.length < 160 ? '## ' + s : s);
  }
  const meta = n => core?.getElementsByTagName(n)[0]?.textContent.trim() || '';
  return { parrafos: p, titulo: titulo || meta('dc:title'), autor: meta('dc:creator'), tablas: doc.getElementsByTagNameNS(W, 'tbl').length };
}

async function pdf(a, avance) {
  const js = await import(new URL('pdf/pdf.min.js', base)); js.GlobalWorkerOptions.workerSrc = new URL('pdf/pdf.worker.min.js', base).href;
  let d; const tarea = js.getDocument({ data: await a.arrayBuffer(), isEvalSupported: false, useSystemFonts: true, verbosity: 0 });
  try { d = await tarea.promise; } catch (e) { throw FALLO(e?.name === 'PasswordException' ? 'clave' : 'mal'); }
  const lineas = [];
  for (let i = 1; i <= d.numPages; i++) {
    avance(i, d.numPages); const pg = await d.getPage(i), alto = pg.view[3] - pg.view[1], { items } = await pg.getTextContent(); let l = null;
    for (const t of items) {
      if (!t.str && !t.hasEOL) continue;
      const [x, y] = [t.transform[4], t.transform[5]], h = Math.hypot(t.transform[2], t.transform[3]) || t.height, girado = Math.abs(t.transform[1]) > .1 * Math.abs(t.transform[0]); if (girado || !t.str.trim()) { if (l && t.str) l.s += ' '; continue; }
      const num = l && h < l.h * .8 && y > l.y + l.h * .15 && Math.abs(y - l.y) < l.h && /^[\d,\-–\s*†‡§]+$/.test(t.str); // Llamada de nota o exponente.
      if (num) { l.s = l.s.trimEnd() + (/\d$/.test(l.s.trimEnd()) ? '^' + t.str.trim() : /\d/.test(t.str) ? ' [' + t.str.trim() + ']' : ''); l.x2 = x + t.width; continue; }
      if (l && Math.abs(y - l.y) < l.h * .5 && x >= l.x2 - l.h) { l.s += (x - l.x2 > l.h * .18 && !/\s$/.test(l.s) && !/^\s/.test(t.str) ? ' ' : '') + t.str; l.x2 = x + t.width; if (h > l.h) l.h = h; }
      else { l = { s: t.str, x, x2: x + t.width, y, h, pg: i, b: (y - pg.view[1]) / alto }; lineas.push(l); }
    }
    pg.cleanup();
  }
  const info = (await d.getMetadata().catch(() => null))?.info || {}, total = d.numPages; await tarea.destroy();
  // Encabezados y pies: se repiten en varias páginas o son solo el número de página.
  const clave = l => l.s.replace(/\d+/g, '#').replace(/\s+/g, ' ').trim(), veces = {};
  const orilla = l => l.b > .86 || l.b < .14; lineas.filter(orilla).forEach(l => (veces[clave(l)] ??= new Set()).add(l.pg));
  const pie = {}; lineas.forEach(l => { if (l.s.trim() && (!pie[l.pg] || l.y < pie[l.pg].y)) pie[l.pg] = l; });
  const v = lineas.filter(l => l.s.trim() && !(pie[l.pg] === l && /^\s*\d{1,4}\s*$/.test(l.s)) && !(orilla(l) && (/^(page\s*)?\d+(\s*(of|\/)\s*\d+)?$/i.test(l.s.trim()) || veces[clave(l)].size >= Math.max(2, Math.min(3, total)))));
  if (!v.length) return { parrafos: [] };
  const cuenta = {}; v.forEach(l => { const k = Math.round(l.h * 2) / 2; cuenta[k] = (cuenta[k] || 0) + l.s.length; }); const cuerpo = +Object.entries(cuenta).sort((x, y) => y[1] - x[1])[0][0];
  const saltos = []; v.forEach((l, i) => { const a = v[i - 1]; if (a && a.pg === l.pg && a.y > l.y && a.y - l.y < 4 * cuerpo) saltos.push(a.y - l.y); }); const inter = saltos.sort((x, y) => x - y)[saltos.length >> 1] || cuerpo * 1.2;
  // Notas al pie, pies de figura y celdas de tablas: letra más pequeña que la del cuerpo. La lista de referencias sí se conserva.
  const ini = v.findIndex(l => REFERENCIAS.test(l.s.trim())), notas = v.filter((l, i) => l.h < cuerpo * .86 && (ini < 0 || i < ini)); for (const l of notas) v.splice(v.indexOf(l), 1);
  const compuestas = new Set(v.flatMap(l => l.s.toLowerCase().match(/\p{L}+-\p{L}+/gu) || [])); // «well-known» partida al final de una línea conserva su guion.
  const unir = (a, b) => { const m = a.match(/(\p{L}+)-$/u), n = b.match(/^\p{L}+/u); if (m && /^\d/.test(b)) return a + b; if (!m || !n) return a + ' ' + b; return (/^\p{Ll}/u.test(b) && !/^(self|well|high|low|long|short|non|cross|co)$/i.test(m[1]) && !compuestas.has((m[1] + '-' + n[0]).toLowerCase()) ? a.slice(0, -1) : a) + b; };
  const p = []; let act = null, ant = null, titulo = '', ht = 0;
  v.filter(l => l.pg === 1).forEach(l => { if (l.h > ht + .5) { ht = l.h; titulo = l.s.trim(); } else if (Math.abs(l.h - ht) <= .5 && titulo.length < 150) titulo += ' ' + l.s.trim(); });
  if (ht < cuerpo * 1.15) titulo = '';
  let autor = '', empezo = !v.some(l => SECCION.test(l.s.trim())); // Antes de la primera sección van autores y afiliaciones, no subtítulos.
  const cerrar = () => { if (act) { const s = act.s.replace(/\s+/g, ' ').trim(); if (s) p.push((act.cab ? '## ' : '') + s); } act = null; };
  for (const l of v) {
    const s = l.s.replace(/\s+/g, ' ').trim(); if (l.pg === 1 && ht >= cuerpo * 1.15 && Math.abs(l.h - ht) <= .5) { cerrar(); ant = l; continue; } // Título.
    empezo ||= SECCION.test(s); if (!empezo && l.pg === 1 && l.h > cuerpo * 1.12 && s.length < 160) { if (!autor && !/\d{4}/.test(s)) { autor = s.replace(/[\d*†‡,]+$/, ''); cerrar(); continue; } }
    const cab = SECCION.test(s) || REFERENCIAS.test(s) || (l.h > cuerpo * 1.12 && s.length < 110 && /^[\d.\s]*\p{Lu}/u.test(s)), seguida = ant && ant.pg === l.pg && ant.y > l.y;
    const lejos = seguida ? ant.y - l.y > inter * 1.45 : false, sangria = seguida && !lejos && l.x - ant.x > cuerpo * .7 && l.x - ant.x < cuerpo * 4 && /[.!?:”"\])]$/.test(act?.s.trimEnd() || '') && /^[\p{Lu}“"(\d]/u.test(s);
    const cortada = act && !act.cab && !/[.!?:”"]\s*(\[[\d,–\- ]+\])?$/.test(act.s.trimEnd()); // La oración sigue en otra línea, columna o página.
    if (!act || cab !== act.cab || (cab && lejos) || sangria || (lejos && !(cortada && /^\p{Ll}/u.test(s))) || (!seguida && !cortada)) { cerrar(); act = { s, cab }; }
    else act.s = unir(act.s, s);
    ant = l;
  }
  cerrar();
  return { parrafos: p.map(x => x.replace(/\u00AD/g, '').replace(/ﬁ/g, 'fi').replace(/ﬂ/g, 'fl')), titulo: titulo || (info.Title && !/\.(docx?|indd|qxd)|untitled|microsoft word/i.test(info.Title) ? info.Title : ''), autor: autor || (/[a-z]/i.test(info.Author || '') ? info.Author : ''), notas: notas.length };
}
