<?php
function espacio_para_crear(): ?int { return (int) yo()['espacio_id'] === 1 ? null : (int) yo()['espacio_id']; }
function texto_editable(int $id): array { $x = fila('SELECT * FROM textos WHERE id=?', [$id]); return $x && puede_editar_contenido($x) ? $x : no_existe(); }
function lista_temas(): array { return array_column(filas('SELECT id,nombre FROM temas t WHERE ' . mi_espacio('t') . ' ORDER BY nombre'), 'nombre', 'id'); }

function ruta_contenidos() {
    $e = opcion('estado', ['borrador', 'publicado', 'archivado'], '');
    vista('contenidos', ['titulo' => t('Contenidos'), 'estado' => $e, 'lista' => filas('SELECT x.*,t.nombre AS tema,(SELECT COUNT(*) FROM ejercicios j WHERE j.texto_id=x.id AND j.activo=1) AS preguntas FROM textos x LEFT JOIN temas t ON t.id=x.tema_id WHERE '
        . mi_texto('x') . ($e ? ' AND x.estado=?' : " AND x.estado<>'archivado'") . ' ORDER BY x.modificado DESC,x.id DESC LIMIT 500', $e ? [$e] : [])]);
}
function ruta_texto() {
    $id = numero('id');
    $x = $id ? texto_editable($id) : ['id' => 0, 'titulo' => '', 'nivel' => 'A2', 'grupo' => 'adolescentes', 'tipo' => 'relato', 'tema_id' => '', 'cuerpo' => '', 'traduccion' => '', 'glosario' => '', 'dibujos' => '', 'portada' => '', 'origen' => 'propio', 'autor' => '', 'licencia' => '', 'referencia' => '', 'estado' => 'borrador', 'modulo' => dato('modulo') === 'academico' ? 'academico' : 'general', 'doc' => 'articulo', 'disciplina_id' => '', 'escalon' => 'intermedio', 'bibliografia' => '', 'propietario_id' => null];
    ver_texto($x);
}
function ver_texto(array $x): void {
    $id = (int) $x['id']; $x['oraciones'] ??= $id ? oraciones_a_texto(oraciones_de($id)) : '';
    vista('texto', ['disciplinas' => lista_disciplinas(), 'titulo' => $id ? $x['titulo'] : t('Texto nuevo'), 'x' => $x, 'temas' => lista_temas(), 'entradas' => $id ? entradas_de_texto($id) : [],
        'preguntas' => $id ? array_map('leer_ejercicio', filas('SELECT * FROM ejercicios WHERE texto_id=? AND activo=1 ORDER BY orden,id', [$id])) : []]);
}
function ruta_texto_guardar() {
    $id = numero('id'); $viejo = $id ? texto_editable($id) : null; $tema = numero('tema_id');
    $d = ['titulo' => dato('titulo', 160), 'nivel' => opcion('nivel', NIVELES, 'A2'), 'grupo' => opcion('grupo', array_keys(GRUPOS), 'adolescentes'),
        'tipo' => opcion('tipo', array_keys(TIPOS_TEXTO), 'relato'), 'tema_id' => isset(lista_temas()[$tema]) ? $tema : null,
        'cuerpo' => dato('cuerpo', 200000), 'traduccion' => dato('traduccion', 200000), 'glosario' => dato('glosario', 8000), 'dibujos' => dato('dibujos', 2000), 'portada' => opcion('portada', array_keys(PORTADAS), ''),
        'origen' => opcion('origen', array_keys(ORIGENES), 'propio'), 'autor' => dato('autor', 160), 'licencia' => dato('licencia', 160), 'referencia' => dato('referencia', 2000),
        'modulo' => $viejo && $viejo['propietario_id'] ? 'academico' : opcion('modulo', ['general', 'academico'], 'general'), 'doc' => opcion('doc', array_keys(DOCUMENTOS), ''), 'escalon' => opcion('escalon', array_keys(ESCALONES), ''), 'disciplina_id' => isset(lista_disciplinas()[numero('disciplina_id')]) ? numero('disciplina_id') : null, 'bibliografia' => dato('bibliografia', 200000)];
    if ($d['modulo'] === 'general') $d = ['doc' => '', 'escalon' => '', 'disciplina_id' => null] + $d; elseif ($d['doc'] === '') $d['doc'] = 'articulo';
    $error = ''; $or = [];
    if ($d['titulo'] === '' || $d['cuerpo'] === '') $error = t('Escriba el título y el texto en inglés.');
    elseif ($d['traduccion'] !== '' && count(parrafos($d['traduccion'])) !== count(parrafos($d['cuerpo'])))
        $error = t('El texto tiene %d párrafos y la traducción %d. Deben coincidir; sepárelos con una línea en blanco.', count(parrafos($d['cuerpo'])), count(parrafos($d['traduccion'])));
    else try { $or = interpretar_oraciones(dato('oraciones', 60000), $d['cuerpo']); } catch (RuntimeException $ex) { $error = $ex->getMessage(); }
    if ($error) { aviso($error, 'mal'); ver_texto($d + ['oraciones' => dato('oraciones', 60000), 'propietario_id' => $viejo['propietario_id'] ?? null, 'id' => $id, 'estado' => $viejo['estado'] ?? 'borrador']); return; }
    $d['palabras'] = contar_palabras($d['cuerpo']);
    if ($id) actualizar('textos', $d, $id); else $id = insertar('textos', $d + ['espacio_id' => espacio_para_crear()]);
    guardar_oraciones($id, $or); if ($d['modulo'] === 'academico' && (!$viejo || $viejo['cuerpo'] !== $d['cuerpo'])) vincular_vocabulario($id);
    aviso(t('Texto guardado.')); ir('texto', ['id' => $id]);
}
function ruta_texto_estado() {
    $x = texto_editable(numero('id')); $e = opcion('estado', ['borrador', 'publicado', 'archivado', 'borrar'], 'borrador');
    if ($e === 'borrar') {
        if ($x['estado'] !== 'archivado') { aviso(t('Archive el texto antes de borrarlo.'), 'mal'); ir('texto', ['id' => $x['id']]); }
        consulta('DELETE FROM textos WHERE id=?', [$x['id']]);
        aviso(t('Texto borrado. El historial de quienes lo leyeron se conserva.')); ir('contenidos');
    }
    actualizar('textos', ['estado' => $e], (int) $x['id']);
    aviso(['borrador' => t('El texto volvió a borrador.'), 'publicado' => t('Texto publicado.'), 'archivado' => t('Texto archivado.')][$e]);
    ir('texto', ['id' => $x['id']]);
}
function ruta_texto_palabra() {
    $x = texto_editable(numero('id'));
    if ($q = numero('quitar')) consulta('DELETE FROM texto_entradas WHERE texto_id=? AND entrada_id=?', [$x['id'], $q]);
    else {
        $w = mb_strtolower(dato('termino', 80)); $n = $w === '' ? null : buscar_entrada($w);
        if (!$n) { if ($w === '') ir('texto', ['id' => $x['id']]); aviso(t('«%s» todavía no está en el vocabulario. Complete sus datos.', $w)); ir('entrada', ['termino' => $w, 'texto' => $x['id']]); }
        consulta('INSERT IGNORE INTO texto_entradas VALUES (?,?)', [$x['id'], $n['id']]);
        aviso(t('Se agregó «%s».', $n['termino']));
    }
    header('Location: ' . url('texto', ['id' => $x['id']]) . '#vocabulario', true, 303); exit;
}
function ejercicio_editable(int $id): array { $q = fila('SELECT * FROM ejercicios WHERE id=? AND uso<>\'diagnostico\' AND activo=1', [$id]) ?? no_existe(); if ($q['texto_id']) texto_editable((int) $q['texto_id']); elseif (!puede_editar_contenido($q)) no_existe(); return $q; }
function ruta_pregunta() {
    $id = numero('id');
    if ($id) { $q = leer_ejercicio(ejercicio_editable($id)); $q['respuestas'] = tipos_ejercicio()[$q['tipo']]['a_texto']($q['datos']); }
    else $q = ['id' => 0, 'categoria_id' => numero('categoria'), 'nivel' => 'A2', 'texto_id' => numero('categoria') ? null : texto_editable(numero('texto'))['id'], 'tipo' => 'seleccion', 'habilidad' => 'literal', 'enunciado' => '', 'respuestas' => '', 'explicacion' => ''];
    vista('pregunta', ['categorias' => lista_categorias(), 'titulo' => $id ? t('Editar pregunta') : t('Pregunta nueva'), 'q' => $q]);
}
function ruta_pregunta_guardar() {
    $id = numero('id'); $viejo = $id ? ejercicio_editable($id) : null; $suelto = $viejo ? !$viejo['texto_id'] : !numero('texto_id');
    $x = $suelto ? null : texto_editable($viejo ? (int) $viejo['texto_id'] : numero('texto_id'));
    $cat = isset(lista_categorias()[numero('categoria_id')]) ? numero('categoria_id') : null; if ($suelto && !$cat) no_existe();
    $tipo = opcion('tipo', array_keys(tipos_ejercicio()), 'seleccion'); $resp = dato('respuestas', 3000);
    $datos = (tipos_ejercicio()[$tipo]['desde_texto'])($resp);
    $d = ['tipo' => $tipo, 'habilidad' => opcion('habilidad', array_keys(HABILIDADES), 'literal'), 'enunciado' => dato('enunciado', 500), 'explicacion' => dato('explicacion', 2000)];
    if ($d['enunciado'] === '' || $datos === null) {
        aviso(t('Revise la pregunta y las respuestas.') . ' ' . t(tipos_ejercicio()[$tipo]['ayuda']), 'mal');
        vista('pregunta', ['categorias' => lista_categorias(), 'titulo' => t('Editar pregunta'), 'q' => $d + ['id' => $id, 'texto_id' => $x['id'] ?? null, 'categoria_id' => $cat, 'nivel' => dato('nivel', 3), 'respuestas' => $resp]]); return;
    }
    $d += ['datos' => json_encode($datos, JSON_UNESCAPED_UNICODE), 'nivel' => $x['nivel'] ?? opcion('nivel', NIVELES, 'A2')];
    if ($suelto) {
        $d['categoria_id'] = $cat;
        $id ? actualizar('ejercicios', $d, $id) : insertar('ejercicios', $d + ['uso' => 'practica', 'espacio_id' => espacio_para_crear()]);
        aviso(t('Pregunta guardada.')); ir('ejercicios', ['categoria' => $cat]);
    }
    if ($id) actualizar('ejercicios', $d, $id);
    else insertar('ejercicios', $d + ['texto_id' => $x['id'], 'orden' => 1 + (int) valor('SELECT MAX(orden) FROM ejercicios WHERE texto_id=?', [$x['id']])]);
    aviso(t('Pregunta guardada.')); header('Location: ' . url('texto', ['id' => $x['id']]) . '#preguntas', true, 303); exit;
}
function ruta_pregunta_borrar() {
    $q = ejercicio_editable(numero('id')); actualizar('ejercicios', ['activo' => 0], (int) $q['id']);
    aviso(t('Pregunta borrada.')); if (!$q['texto_id']) ir('ejercicios', ['categoria' => $q['categoria_id']]);
    header('Location: ' . url('texto', ['id' => $q['texto_id']]) . '#preguntas', true, 303); exit;
}

function ruta_palabras() {
    $q = dato('q', 60); $b = '%' . addcslashes($q, '%_\\') . '%';
    vista('palabras', ['titulo' => t('Vocabulario'), 'q' => $q, 'lista' => filas('SELECT n.*,(SELECT a.significado FROM acepciones a WHERE a.entrada_id=n.id ORDER BY a.orden,a.id LIMIT 1) AS significado FROM entradas n WHERE activo=1 AND '
        . mi_espacio('n') . ' AND n.termino LIKE ? ORDER BY n.termino LIMIT 1000', [$b])]);
}
function entrada_editable(int $id): array { $n = fila('SELECT * FROM entradas WHERE id=? AND activo=1', [$id]); return $n && puede_editar_contenido($n) ? completar_entrada($n) + ['correcciones' => filas('SELECT * FROM correcciones WHERE entrada_id=? ORDER BY id', [$n['id']])] : no_existe(); }
function ruta_entrada() {
    $id = numero('id');
    vista('entrada', ['titulo' => $id ? t('Editar palabra') : t('Palabra nueva'), 'texto' => numero('texto'), 'n' => $id ? entrada_editable($id)
        : ['id' => 0, 'termino' => dato('termino', 80), 'ipa' => '', 'clase' => '', 'nivel' => 'A2', 'tipo' => 'palabra', 'formas' => '[]', 'sinonimos' => '', 'antonimos' => '', 'nota' => '', 'acepciones' => [], 'uso' => '', 'estructura' => '', 'academica' => '', 'funcion' => '', 'correcciones' => []]]);
}
function ruta_entrada_guardar() {
    $id = numero('id'); if ($id) entrada_editable($id);
    $tx = numero('texto') ? texto_editable(numero('texto')) : null;
    if ($id && numero('borrar')) { actualizar('entradas', ['activo' => 0], $id); aviso(t('Palabra borrada.')); ir('palabras'); }
    $term = mb_strtolower(dato('termino', 80));
    $formas = array_values(array_unique(array_filter(array_map('trim', explode(',', mb_strtolower(dato('formas', 500)))))));
    $ac = [];
    foreach ((array) ($_POST['ac'] ?? []) as $a) {
        if (!is_array($a) || !is_string($a['significado'] ?? null) || trim($a['significado']) === '') continue;
        $ej = [];
        foreach (explode("\n", is_string($a['ejemplos'] ?? null) ? $a['ejemplos'] : '') as $l) {
            [$en, $es] = array_pad(array_map('trim', explode(' = ', trim($l), 2)), 2, '');
            if ($en !== '') $ej[] = ['ingles' => mb_substr($en, 0, 400), 'espanol' => mb_substr($es, 0, 400)];
        }
        $ac[] = ['significado' => mb_substr(trim($a['significado']), 0, 255), 'contexto' => mb_substr(trim((string) (is_string($a['contexto'] ?? null) ? $a['contexto'] : '')), 0, 255), 'ejemplos' => array_slice($ej, 0, 20)];
    }
    $co = [];
    foreach (explode("\n", dato('correcciones', 4000)) as $l)
        if (preg_match('/^(.+?)\s*=>\s*([^|]+?)\s*(?:\|\s*(.*))?$/u', trim($l), $m)) $co[] = ['incorrecta' => mb_substr($m[1], 0, 400), 'correcta' => mb_substr($m[2], 0, 400), 'explicacion' => mb_substr($m[3] ?? '', 0, 400)];
    $d = ['termino' => $term, 'ipa' => dato('ipa', 100), 'clase' => dato('clase', 40), 'nivel' => opcion('nivel', NIVELES, 'A2'), 'tipo' => opcion('tipo', ['palabra', 'phrasal', 'expresion', 'conector'], 'palabra'),
        'formas' => json_encode($formas, JSON_UNESCAPED_UNICODE), 'sinonimos' => dato('sinonimos'), 'antonimos' => dato('antonimos'), 'uso' => opcion('uso', ['S', 'I', 'N'], ''), 'estructura' => dato('estructura', 200), 'academica' => opcion('academica', array_keys(CATEGORIAS_ACAD), ''), 'funcion' => dato('funcion'), 'nota' => dato('nota', 2000)];
    $esp = $id ? valor('SELECT espacio_id FROM entradas WHERE id=?', [$id]) : espacio_para_crear();
    $rep = valor('SELECT id FROM entradas WHERE termino=? AND activo=1 AND id<>? AND espacio_id <=> ?', [$term, $id, $esp]);
    if ($term === '' || !$ac || $rep) {
        aviso($rep ? t('Esa palabra ya existe en el vocabulario.') : t('Escriba la palabra y al menos un significado.'), 'mal');
        vista('entrada', ['titulo' => t('Editar palabra'), 'texto' => $tx['id'] ?? 0, 'n' => $d + ['id' => $id, 'acepciones' => $ac, 'correcciones' => $co]]); return;
    }
    en_transaccion(function () use (&$id, $d, $ac, $co, $tx, $esp) {
        if ($id) { actualizar('entradas', $d, $id); consulta('DELETE FROM acepciones WHERE entrada_id=?', [$id]); consulta('DELETE FROM correcciones WHERE entrada_id=?', [$id]); }
        else $id = insertar('entradas', $d + ['espacio_id' => $esp]);
        foreach ($ac as $o => $a) {
            $aid = insertar('acepciones', ['entrada_id' => $id, 'significado' => $a['significado'], 'contexto' => $a['contexto'], 'orden' => $o]);
            foreach ($a['ejemplos'] as $j) insertar('ejemplos', $j + ['acepcion_id' => $aid]);
        }
        foreach ($co as $c) insertar('correcciones', $c + ['entrada_id' => $id]);
        if ($tx) consulta('INSERT IGNORE INTO texto_entradas VALUES (?,?)', [$tx['id'], $id]);
    });
    aviso(t('Palabra guardada.')); $tx ? ir('texto', ['id' => $tx['id']]) : ir('palabras', ['q' => $term]);
}

function ruta_temas() { vista('temas', ['titulo' => t('Temas'), 'lista' => filas('SELECT t.*,(SELECT COUNT(*) FROM textos x WHERE x.tema_id=t.id) AS usos FROM temas t WHERE ' . mi_espacio('t') . ' ORDER BY nombre')]); }
function ruta_tema_guardar() {
    $id = numero('id'); $n = dato('nombre', 80);
    if ($n === '') aviso(t('Escriba el nombre del tema.'), 'mal');
    elseif ($id) {
        $t = fila('SELECT * FROM temas WHERE id=?', [$id]); if (!$t || !puede_editar_contenido($t)) no_existe();
        actualizar('temas', ['nombre' => $n, 'activo' => numero('activo') ? 1 : 0], $id); aviso(t('Cambios guardados.'));
    } else { insertar('temas', ['nombre' => $n, 'espacio_id' => espacio_para_crear()]); aviso(t('Tema agregado.')); }
    ir('temas');
}

function lista_categorias(): array { return array_column(filas('SELECT id,nombre FROM categorias c WHERE ' . mi_espacio('c') . ' ORDER BY nombre'), 'nombre', 'id'); }
function ruta_ejercicios() {
    $c = numero('categoria'); $cat = $c ? fila('SELECT * FROM categorias c WHERE id=? AND ' . mi_espacio('c'), [$c]) ?? no_existe() : null;
    vista('ejercicios', ['titulo' => $cat ? t($cat['nombre']) : t('Ejercicios'), 'cat' => $cat,
        'categorias' => filas("SELECT c.*,(SELECT COUNT(*) FROM ejercicios j WHERE j.categoria_id=c.id AND j.activo=1) AS cuantos FROM categorias c WHERE " . mi_espacio('c') . ' ORDER BY nombre'),
        'lista' => $cat ? filas("SELECT * FROM ejercicios j WHERE uso='practica' AND activo=1 AND categoria_id=? AND " . mi_espacio('j') . ' ORDER BY nivel,orden,id', [$c]) : []]);
}
function ruta_categoria_guardar() {
    $id = numero('id'); $n = dato('nombre', 80);
    if ($n === '') { aviso(t('Escriba el nombre de la categoría.'), 'mal'); ir('ejercicios'); }
    if ($id) {
        $c = fila('SELECT * FROM categorias WHERE id=?', [$id]); if (!$c || !puede_editar_contenido($c)) no_existe();
        actualizar('categorias', ['nombre' => $n, 'activo' => numero('activo') ? 1 : 0], $id); aviso(t('Cambios guardados.')); ir('ejercicios', ['categoria' => $id]);
    }
    if (in_array(mb_strtolower($n), array_map('mb_strtolower', lista_categorias()), true)) { aviso(t('Esa categoría ya existe.'), 'mal'); ir('ejercicios'); }
    $id = insertar('categorias', ['nombre' => $n, 'espacio_id' => espacio_para_crear()]); aviso(t('Categoría agregada.')); ir('ejercicios', ['categoria' => $id]);
}
function ruta_texto_duplicar() {
    $x = texto_editable(numero('id'));
    $n = en_transaccion(function () use ($x) {
        $c = array_diff_key($x, array_flip(['id', 'creado', 'modificado'])); $c['titulo'] = mb_substr($x['titulo'], 0, 150) . ' (2)'; $c['estado'] = 'borrador';
        $n = insertar('textos', $c);
        consulta('INSERT INTO texto_entradas (texto_id,entrada_id) SELECT ?,entrada_id FROM texto_entradas WHERE texto_id=?', [$n, $x['id']]);
        consulta('INSERT INTO ejercicios (texto_id,uso,tipo,habilidad,nivel,enunciado,datos,explicacion,orden,generado) SELECT ?,uso,tipo,habilidad,nivel,enunciado,datos,explicacion,orden,generado FROM ejercicios WHERE texto_id=? AND activo=1', [$n, $x['id']]);
        consulta('INSERT INTO oraciones (texto_id,orden,partes,traduccion,literal,explicacion) SELECT ?,orden,partes,traduccion,literal,explicacion FROM oraciones WHERE texto_id=?', [$n, $x['id']]);
        return $n;
    });
    aviso(t('Se creó una copia como borrador.')); ir('texto', ['id' => $n]);
}
function ruta_pregunta_mover() {
    $q = ejercicio_editable(numero('id')); if (!$q['texto_id']) no_existe();
    $ids = array_map('intval', columna('SELECT id FROM ejercicios WHERE texto_id=? AND activo=1 ORDER BY orden,id', [$q['texto_id']]));
    $i = array_search((int) $q['id'], $ids, true); $j = $i + (numero('abajo') ? 1 : -1);
    if (isset($ids[$j])) { [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]]; foreach ($ids as $o => $id) actualizar('ejercicios', ['orden' => $o], $id); }
    header('Location: ' . url('texto', ['id' => $q['texto_id']]) . '#preguntas', true, 303); exit;
}
