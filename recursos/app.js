// Funciones del navegador: voz, consulta de palabras, preguntas y cuentos. La aplicación funciona sin este archivo, con menos comodidades.
(() => {
  const $ = (s, r = document) => r.querySelector(s), $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const cuerpo = document.body, ficha = cuerpo.dataset.ficha, LENGUA = cuerpo.dataset.lengua || 'en';
  const crear = (tag, clase, texto, attrs = {}) => { const n = document.createElement(tag); if (clase) n.className = clase; if (texto != null) n.textContent = texto; for (const k in attrs) n.setAttribute(k, attrs[k]); return n; };
  async function enviar(ruta, datos) {
    const r = await fetch('index.php?r=' + ruta, { method: 'POST', headers: { 'X-Ficha': ficha }, body: new URLSearchParams(datos) });
    const d = await r.json().catch(() => ({ error: '' }));
    if (!r.ok) throw new Error(d.error || '');
    return d;
  }

  // ---- Voz del dispositivo ----
  const voz = window.speechSynthesis; let sonando = null;
  function elegirVoz() {
    const a = cuerpo.dataset.acento || LENGUA, v = voz.getVoices().map(x => [x, x.lang.replace('_', '-')]);
    return (v.find(x => x[1] === a && /natural|enhanced|google|premium/i.test(x[0].name)) || v.find(x => x[1] === a) || v.find(x => x[1].startsWith(LENGUA)) || [])[0];
  }
  function decir(texto, boton) {
    if (!voz) return;
    const otra = sonando !== boton; voz.cancel(); if (sonando) sonando.classList.remove('sonando'); sonando = null;
    if (!otra) return; // Tocar otra vez el mismo botón detiene la voz.
    const u = new SpeechSynthesisUtterance(texto); const v = elegirVoz();
    u.lang = cuerpo.dataset.acento || LENGUA; if (v) u.voice = v; u.rate = cuerpo.dataset.velocidad === 'lenta' ? 0.75 : 0.95;
    sonando = boton; boton.classList.add('sonando');
    u.onend = u.onerror = () => { boton.classList.remove('sonando'); if (sonando === boton) sonando = null; };
    voz.speak(u);
  }
  if (voz) { voz.getVoices(); $$('[data-voz]').forEach(b => b.hidden = false); addEventListener('pagehide', () => voz.cancel()); }

  document.addEventListener('click', ev => {
    const b = ev.target.closest('[data-voz]'); if (b) { ev.preventDefault(); decir(b.dataset.voz, b); }
    const m = $('.mas[open]'); if (m && !m.contains(ev.target)) m.open = false;
  });
  document.addEventListener('submit', ev => {
    const q = ev.submitter?.dataset.confirmar || ev.target.dataset.confirmar; if (q && !confirm(q)) ev.preventDefault();
  });
  document.addEventListener('keydown', ev => { if (ev.key === 'Escape') { const m = $('.mas[open]'); if (m) m.open = false; cerrar(); } });

  // ---- Estado de las palabras en el diccionario ----
  document.addEventListener('change', async ev => {
    const s = ev.target.closest('[data-estado]'); if (!s) return;
    const antes = s.className;
    try { const d = await enviar('palabra_estado', { id: s.dataset.estado, estado: s.value }); s.className = d.estado; marcar(s.dataset.entrada, d.estado); }
    catch (e) { s.value = antes; alert(e.message || 'Error'); }
  });
  const marcar = (id, estado) => { if (id) $$(`.clave[data-e="${CSS.escape(id)}"]`).forEach(b => b.className = 'clave ' + estado); };

  // ---- Tamaño de la letra: con los botones o con dos dedos. El texto se reacomoda al ancho, a diferencia del zoom del navegador ----
  const zona = $('.lector, .practica, .repasar');
  if (zona) {
    const raiz = document.documentElement, caja = $('.tamano'), MIN = 80, MAX = 200; let tam = 100;
    try { tam = +localStorage.getItem('letra') || 100; } catch { /* Sin almacenamiento se empieza en 100. */ }
    const aplicar = n => { tam = Math.max(MIN, Math.min(MAX, Math.round(n))); raiz.style.fontSize = tam === 100 ? '' : tam + '%'; if (caja) { $('output', caja).textContent = tam + ' %'; $('[data-letra="-1"]', caja).disabled = tam <= MIN; $('[data-letra="1"]', caja).disabled = tam >= MAX; } };
    const guardar = () => { try { localStorage.setItem('letra', tam); } catch { /* Se pierde al cerrar. */ } };
    // Cambia el tamaño sin que se mueva de lugar lo que se estaba leyendo.
    const conAncla = (n, x, y) => { const e = document.elementFromPoint(x, y), a = e && zona.contains(e) ? e : null, r = a?.getBoundingClientRect(), p = r && r.height ? (y - r.top) / r.height : 0; aplicar(n); if (a) { const q = a.getBoundingClientRect(); scrollBy({ top: q.top + q.height * p - y, behavior: 'instant' }); } };
    aplicar(tam);
    if (caja) { caja.hidden = false; $$('[data-letra]', caja).forEach(b => b.onclick = () => { aplicar(tam + 10 * b.dataset.letra); guardar(); }); }
    zona.classList.add('dedos'); let ini = 0, base = 100, cuadro = 0;
    const lejos = t => Math.hypot(t[0].clientX - t[1].clientX, t[0].clientY - t[1].clientY);
    zona.addEventListener('touchstart', ev => { if (ev.touches.length === 2) { ini = lejos(ev.touches); base = tam; } }, { passive: true });
    zona.addEventListener('touchmove', ev => {
      if (!ini || ev.touches.length !== 2) return; ev.preventDefault(); const t = ev.touches, n = base * lejos(t) / ini, x = (t[0].clientX + t[1].clientX) / 2, y = (t[0].clientY + t[1].clientY) / 2;
      if (!cuadro) cuadro = requestAnimationFrame(() => { cuadro = 0; if (Math.abs(n - tam) >= 2) conAncla(n, x, y); });
    }, { passive: false });
    ['touchend', 'touchcancel'].forEach(k => zona.addEventListener(k, ev => { if (ini && ev.touches.length < 2) { ini = 0; guardar(); } }));
    zona.addEventListener('gesturestart', ev => ev.preventDefault()); // Safari en iPhone.
  }

  // ---- Glosa: ficha de la palabra tocada ----
  const glosa = $('#glosa'), lector = $('.lector'); let activa = null;
  function cerrar() { if (glosa && !glosa.hidden) { glosa.hidden = true; activa?.classList.remove('activa'); if (activa?.matches('.clave')) activa.focus(); activa = null; } }
  if (glosa) {
    const T = JSON.parse(glosa.dataset.textos);
    const linea = (clase, partes) => { const p = crear('p', clase); partes.forEach(x => p.append(x)); return p; };
    const dicho = t => { const b = crear('button', 'voz', null, { type: 'button', 'data-voz': t, 'aria-label': T.escuchar }); b.innerHTML = '<svg class="icono" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 9v6h4l5 4V5L8 9zM16.500 9a4 4 0 010 6M19 6.500a8 8 0 010 11"/></svg>'; b.hidden = !voz; return b; };
    function selEstado(d) {
      const s = crear('select', d.mio.estado, null, { 'data-estado': d.mio.id, 'aria-label': T.mio }); if (d.entrada) s.dataset.entrada = d.entrada.id;
      for (const k in T.estados) { const o = crear('option', '', T.estados[k], { value: k }); o.selected = k === d.mio.estado; s.append(o); }
      return linea('mio', [T.mio + ' ', s]);
    }
    function pintar(d) {
      glosa.replaceChildren(); const n = d.entrada;
      if (d.inferir && d.significado) { // Primero se intenta deducir por el contexto.
        const c = crear('div', 'glosa-cab'), b = crear('button', 'principal', T.ver, { type: 'button' });
        c.append(crear('strong', 'titulo-en', d.termino, { lang: LENGUA }), dicho(d.termino), crear('button', 'texto', T.cerrar, { type: 'button', 'data-cerrar': '' }));
        b.onclick = () => { d.inferir = false; pintar(d); $('[data-cerrar]', glosa).focus(); }; glosa.append(c, linea('', [T.inferir]), b); return;
      }
      const cab = crear('div', 'glosa-cab'); cab.append(crear('strong', 'titulo-en', d.termino, { lang: LENGUA }), dicho(d.termino), crear('button', 'texto', T.cerrar, { type: 'button', 'data-cerrar': '' }));
      glosa.append(cab);
      if (n && (n.ipa || n.clase)) glosa.append(linea('', [...(n.ipa ? [crear('span', 'ipa', '/' + n.ipa + '/'), ' '] : []), n.clase]));
      if (n) n.acepciones.forEach(a => {
        glosa.append(linea('', [crear('b', 'es', a.significado, { lang: 'es' }), a.contexto ? '. ' + a.contexto : '']));
        a.ejemplos.slice(0, 2).forEach(j => glosa.append(linea('ejemplo', [crear('span', '', j.ingles, { lang: LENGUA }), crear('br'), crear('span', 'es', j.espanol, { lang: 'es' })])));
      });
      else if (d.significado) glosa.append(linea('', [crear('b', 'es', d.significado, { lang: 'es' })]));
      if (n?.funcion) glosa.append(linea('', [T.fun + ': ' + n.funcion + '.']));
      if (n?.sinonimos) glosa.append(linea('', [T.sin + ': ', crear('span', '', n.sinonimos, { lang: LENGUA })]));
      if (n?.antonimos) glosa.append(linea('', [T.ant + ': ', crear('span', '', n.antonimos, { lang: LENGUA })]));
      if (n?.nota) glosa.append(linea('', [n.nota]));
      if (n?.ficha) glosa.append(linea('', [crear('a', '', T.ficha, { href: 'index.php?r=ficha&id=' + n.id })]));
      if (d.mio) glosa.append(selEstado(d));
      else {
        const f = crear('form'); let campo = null;
        if (!d.significado) { f.append(linea('', [T.no])); const l = crear('label', '', T.sig, { for: 'gsig' }); campo = crear('input', '', null, { id: 'gsig', maxlength: 255, required: '' }); f.append(l, campo); }
        const b = crear('button', '', T.guardar); f.append(b);
        f.onsubmit = async ev => {
          ev.preventDefault(); b.disabled = true;
          try {
            const r = await enviar('palabra_guardar', { e: n?.id || 0, t: lector.dataset.texto, termino: d.termino, significado: campo ? campo.value : d.significado });
            d.mio = r.mio; d.significado = r.mio.significado; pintar(d); marcar(n && String(n.id), r.mio.estado);
          } catch (e) { b.disabled = false; f.append(linea('veredicto mal', [e.message || T.error])); }
        };
        glosa.append(f);
      }
    }
    lector.addEventListener('keydown', ev => { if ((ev.key === 'Enter' || ev.key === ' ') && ev.target.matches('.clave')) { ev.preventDefault(); ev.target.click(); } });
    lector.addEventListener('click', async ev => {
      if (ev.target.closest('[data-cerrar]')) return cerrar();
      const w = ev.target.closest('.clave, .w'); if (!w || String(getSelection()).trim()) return;
      activa?.classList.remove('activa'); activa = w; w.classList.add('activa');
      try {
        const d = await enviar('palabra', { w: w.textContent, e: w.dataset.e || 0, t: lector.dataset.texto });
        if (activa !== w) return;
        pintar(d); glosa.hidden = false; if (d.mio) marcar(w.dataset.e, d.mio.estado);
        // En el teléfono la ficha ocupa la parte inferior: se sube la palabra si quedó tapada.
        const y = w.getBoundingClientRect(), g = glosa.getBoundingClientRect();
        if (getComputedStyle(glosa).position === 'fixed' && y.bottom > g.top) scrollBy({ top: y.bottom - g.top + 24, behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
      } catch (e) { glosa.replaceChildren(crear('p', 'veredicto mal', e.message || T.error)); glosa.hidden = false; }
    });
  }

  // ---- Preguntas ----
  const form = $('#preguntas[data-momento]');
  if (form) {
    let seg = 0; setInterval(() => { if (!document.hidden) form.segundos.value = ++seg; }, 1000);
    if (form.dataset.momento === '1') $$('[data-comprobar]', form).forEach(b => {
      b.hidden = false; const fs = b.closest('fieldset'), v = $('.veredicto', fs);
      b.onclick = async () => {
        const c = $$('input, textarea', fs).find(i => i.type === 'radio' ? i.checked : i.value.trim());
        if (!c) { ($('input, textarea', fs)).reportValidity(); return; }
        b.disabled = true;
        try {
          const d = await enviar('comprobar', { lectura: form.lectura.value, ejercicio: fs.dataset.ejercicio, respuesta: c.value }), [bien, mal, es] = JSON.parse(v.dataset.textos);
          v.className = 'veredicto ' + (d.correcta ? 'bien' : 'mal'); v.replaceChildren(crear('b', '', d.correcta ? bien : mal), ' ');
          if (d.abierta) { v.append(d.explicacion); if (d.solucion) v.append(' ' + es + ' ', crear('span', '', d.solucion, { lang: LENGUA })); d.explicacion = ''; }
          else if (!d.correcta) v.append(es + ' ', crear('span', '', d.solucion.replace(/\.$/, ''), { lang: LENGUA }), '. ');
          v.append(d.explicacion); fs.classList.add('hecha');
          $$('input, textarea, button:not([data-voz])', fs).forEach(i => { if (i !== c) i.disabled = true; else if (i.type !== 'radio') i.readOnly = true; });
          b.hidden = true;
        } catch (e) { b.disabled = false; v.className = 'veredicto mal'; v.textContent = e.message || 'Error'; }
      };
    });
    form.addEventListener('keydown', ev => { if (ev.key === 'Enter' && ev.target.matches('input')) { ev.preventDefault(); const b = $('[data-comprobar]', ev.target.closest('fieldset')); if (b && !b.disabled && !b.hidden) b.click(); } });
    $$('.ordenar', form).forEach(o => {
      const i = $('input', o), fs = $$('[data-ficha]', o);
      fs.forEach(f => f.onclick = () => { i.value = (i.value + ' ' + f.textContent).trim(); f.disabled = true; });
      $('[data-vaciar]', o).onclick = () => { i.value = ''; fs.forEach(f => f.disabled = false); };
    });
  }

  // ---- Repaso: tiempo dedicado y enfoque ----
  const rep = $('#repasar');
  if (rep) { let s = 0; setInterval(() => { if (!document.hidden && rep.segundos) rep.segundos.value = ++s; }, 1000); const c = $('.respuesta', rep) || $('[data-foco]'); c?.focus({ preventScroll: true }); }

  // ---- Cuentos: una oración por página ----
  const cuento = $('.cuento');
  if (cuento) {
    const h = $$('.hoja', cuento), nav = $('.pasar', cuento), sig = $('[data-siguiente]', nav), ant = $('[data-anterior]', nav), txt = sig.textContent; let i = 0;
    nav.hidden = false;
    const ver = () => { voz?.cancel(); cerrar(); h.forEach((x, k) => x.hidden = k !== i); const fin = i === h.length; form.hidden = !fin; nav.hidden = false; sig.hidden = fin; ant.disabled = i === 0;
      sig.textContent = i === h.length - 1 ? sig.dataset.fin : txt; $('[data-pagina]', nav).textContent = fin ? '' : (i + 1) + ' / ' + h.length; };
    sig.onclick = () => { i++; ver(); scrollTo(0, 0); }; ant.onclick = () => { i--; ver(); }; ver();
  }

  // ---- Lectura académica: resalta un rasgo del lenguaje cada vez ----
  const marcas = $('.marcas');
  if (marcas) {
    marcas.hidden = false; const bs = $$('[data-marca]', marcas);
    bs.forEach(b => b.onclick = () => { const on = b.getAttribute('aria-pressed') !== 'true';
      bs.forEach(x => { const k = x.dataset.marca, v = on && x === b; x.setAttribute('aria-pressed', v); lector.classList.toggle('ver-' + k, v); $(`[data-ayuda="${k}"]`, marcas).hidden = !v; }); });
  }

  // ---- Documentos propios: el PDF o el Word se leen en el navegador ----
  const cargar = $('[data-cargar]');
  if (cargar) {
    cargar.hidden = false; const T = JSON.parse(cargar.dataset.textos), est = $('.estado-carga', cargar), arch = $('input[type=file]', cargar);
    arch.onchange = async () => {
      const a = arch.files[0]; if (!a) return; arch.disabled = true; est.className = 'estado-carga'; est.textContent = T.leyendo;
      try {
        const m = await import(new URL(cargar.dataset.cargar, document.baseURI)), d = await m.leer(a, (p, n) => est.textContent = T.pagina.replace('%d', p).replace('%d', n));
        if (!d.cuerpo.trim()) throw { codigo: 'vacio' };
        const f = arch.form; f.cuerpo.value = d.cuerpo.slice(0, 200000); f.bibliografia.value = d.bibliografia; if (!f.titulo.value) f.titulo.value = d.titulo.slice(0, 160); if (!f.autor.value && d.autor) f.autor.value = d.autor.slice(0, 160);
        f.cuerpo.dispatchEvent(new Event('input', { bubbles: true }));
        est.textContent = T.listo.replace('%d', d.cuerpo.split(/\s+/).length) + (d.tablas ? ' ' + T.tablas.replace('%d', d.tablas) : '') + (d.notas ? ' ' + T.notas.replace('%d', d.notas) : '');
      } catch (e) { est.className = 'estado-carga veredicto mal'; est.textContent = T[e?.codigo] || T.mal; if (!e?.codigo) console.warn(e); }
      arch.disabled = false;
    };
  }

  // ---- Configuración: muestra de la letra elegida ----
  const muestra = $('[data-muestra]');
  if (muestra) {
    const f = $('[name="o[fuente]"]'), t = $('[name="o[letra]"]');
    const ver = () => muestra.className = 'muestra lee-' + (f.value === 'auto' ? muestra.dataset.muestra : f.value) + ' letra-' + t.value;
    f.addEventListener('change', ver); t.addEventListener('change', ver); ver();
  }

  // ---- Editor: ayuda según el tipo de pregunta ----
  const tipo = $('#tipo'), ayudas = $$('[data-para]');
  if (tipo && ayudas.length) { const f = () => ayudas.forEach(a => a.hidden = a.dataset.para !== tipo.value); tipo.onchange = f; f(); }
  // Avisa antes de perder cambios en el editor.
  const largo = $('.ficha-form.ancha'); if (largo) { let sucio = false; largo.addEventListener('input', () => sucio = true); largo.addEventListener('submit', () => sucio = false); addEventListener('beforeunload', ev => { if (sucio) ev.preventDefault(); }); }
})();
