<?php
function buscar_textos(array $f): array {
    $g = grupos_visibles();
    $w = ["x.estado='publicado'", "x.modulo='general'", mi_espacio('x'), 'x.grupo IN (' . implode(',', array_fill(0, count($g), '?')) . ')']; $p = $g;
    if (!empty($f['nivel'])) { $w[] = 'x.nivel=?'; $p[] = $f['nivel']; }
    if (!empty($f['tema'])) { $w[] = 'x.tema_id=?'; $p[] = $f['tema']; }
    if (!empty($f['grupo'])) { $w[] = 'x.grupo=?'; $p[] = $f['grupo']; }
    elseif (!es_nino()) $w[] = "x.grupo<>'ninos'";
    if (!empty($f['origen'])) { $w[] = 'x.origen=?'; $p[] = $f['origen']; }
    if (!empty($f['q'])) { $w[] = '(x.titulo LIKE ? OR x.autor LIKE ?)'; $b = '%' . addcslashes($f['q'], '%_\\') . '%'; array_push($p, $b, $b); }
    $u = (int) yo()['id'];
    return filas("SELECT x.id,x.titulo,LEFT(x.cuerpo,260) AS comienzo,x.nivel,x.tipo,x.origen,x.autor,x.palabras,x.grupo,x.tema_id,x.dibujos,x.portada,t.nombre AS tema,
        (SELECT COUNT(*) FROM texto_entradas y WHERE y.texto_id=x.id) AS claves,
        (SELECT COUNT(*) FROM texto_entradas y JOIN entradas n ON n.id=y.entrada_id JOIN diccionario_personal d ON d.termino=n.termino AND d.usuario_id=$u AND d.estado='conocida' WHERE y.texto_id=x.id) AS conocidas,
        (SELECT ROUND(100*MAX(l.aciertos/NULLIF(l.total,0))) FROM lecturas l WHERE l.texto_id=x.id AND l.usuario_id=$u AND l.terminada IS NOT NULL) AS mejor,
        (SELECT COUNT(*) FROM lecturas l WHERE l.texto_id=x.id AND l.usuario_id=$u AND l.terminada IS NOT NULL) AS veces
        FROM textos x LEFT JOIN temas t ON t.id=x.tema_id WHERE " . implode(' AND ', $w) . ' ORDER BY x.nivel,x.titulo LIMIT 300', $p);
}

function recomendar(): array {
    $mio = indice_nivel(config('nivel_lectura')); $temas = config('temas'); $or = config('origenes');
    $clasico = fn($x) => in_array($x['origen'], ['clasico', 'adaptado'], true) ? 0 : 1;
    $lim = ['exacto' => 1, 'cercano' => 2, 'todos' => 99][config('margen')];
    $max = ['corta' => 150, 'media' => 250, 'libre' => PHP_INT_MAX][config('extension')];
    $r = array_filter(buscar_textos([]), fn($x) => !$x['veces'] && abs(indice_nivel($x['nivel']) - $mio) <= $lim
        && $x['palabras'] <= $max && (!$or || in_array($x['origen'], $or)) && (!$temas || in_array($x['tema_id'], $temas)));
    usort($r, fn($a, $b) => abs(indice_nivel($a['nivel']) - $mio) <=> abs(indice_nivel($b['nivel']) - $mio) ?: $clasico($a) <=> $clasico($b) ?: $a['id'] <=> $b['id']);
    return array_slice($r, 0, 3);
}

function ruta_inicio() {
    if (puede('admin') && (int) yo()['espacio_id'] === 1) copia_semanal();
    $u = yo()['id'];
    if (es_nino()) { vista('inicio_ninos', ['titulo' => t('Inicio'), 'repaso' => contar_repaso((int) $u), 'textos' => buscar_textos([])]); return; }
    vista('inicio', ['titulo' => t('Inicio'), 'recomendadas' => recomendar(),
        'repaso' => contar_repaso((int) $u), 'sesion' => sesion_en_curso(),
        'pendiente' => fila('SELECT l.texto_id,l.titulo,(SELECT COUNT(*) FROM respuestas r WHERE r.lectura_id=l.id) AS hechas,l.ejercicios FROM lecturas l JOIN textos x ON x.id=l.texto_id AND x.estado=\'publicado\' WHERE l.usuario_id=? AND l.terminada IS NULL ORDER BY l.id DESC LIMIT 1', [$u]),
        'diagnostico' => fila('SELECT * FROM diagnosticos WHERE usuario_id=? ORDER BY id DESC LIMIT 1', [$u]),
        'palabras' => array_column(filas('SELECT estado,COUNT(*) n FROM diccionario_personal WHERE usuario_id=? GROUP BY estado', [$u]), 'n', 'estado'),
        'ultimas' => filas('SELECT id,titulo,nivel,terminada,aciertos,total FROM lecturas WHERE usuario_id=? AND clase=\'lectura\' AND terminada IS NOT NULL ORDER BY terminada DESC,id DESC LIMIT 5', [$u])]);
}

function ruta_lecturas() {
    $f = ['nivel' => opcion('nivel', NIVELES, ''), 'tema' => numero('tema'), 'grupo' => opcion('grupo', grupos_visibles(), ''), 'origen' => opcion('origen', array_keys(ORIGENES), ''), 'q' => dato('q', 60)];
    vista('lecturas', ['titulo' => t('Lecturas'), 'f' => $f, 'textos' => buscar_textos($f),
        'temas' => array_column(filas('SELECT id,nombre FROM temas t WHERE activo=1 AND ' . mi_espacio('t') . ' ORDER BY nombre'), 'nombre', 'id')]);
}

function ruta_leer() {
    $x = texto_visible(numero('id')) ?? no_existe();
    if ($x['modulo'] === 'academico') { require_once RAIZ . '/app/controladores/academico.php'; leer_academico($x); return; }
    $l = abrir_lectura($x);
    vista(es_nino() ? 'leer_ninos' : 'leer', ['titulo' => $x['titulo'], 'x' => $x, 'lectura' => $l, 'entradas' => entradas_de_texto((int) $x['id']),
        'ejercicios' => ejercicios_de($l),
        'hechas' => array_column(filas('SELECT ejercicio_id,respuesta,solucion,explicacion,correcta FROM respuestas WHERE lectura_id=?', [$l['id']]), null, 'ejercicio_id')]);
}

/** Consulta de una palabra tocada en el texto. */
function ruta_palabra() {
    $w = dato('w', 80); $id = numero('e'); $texto = numero('t') ? texto_visible(numero('t')) : null;
    $n = $id ? entrada_visible($id) : null;
    $gl = $texto ? (leer_glosario($texto['glosario'])[normalizar($w)] ?? '') : '';
    if (!$n && $gl === '') $n = buscar_entrada($w);
    $term = $n ? $n['termino'] : mb_strtolower($w);
    $sig = $n ? ($n['acepciones'][0]['significado'] ?? '') : $gl;
    if (config('guardar_auto') && $sig !== '') guardar_en_diccionario($term, $sig, $n ? (int) $n['id'] : null, $texto ? (int) $texto['id'] : null);
    $mio = fila('SELECT id,estado,significado FROM diccionario_personal WHERE usuario_id=? AND termino=?', [yo()['id'], $term]);
    json_salida(['inferir' => !$mio && $texto && $texto['modulo'] === 'academico' && config('acad_inferir'), 'termino' => $term, 'significado' => $sig ?: ($mio['significado'] ?? ''), 'mio' => $mio,
        'entrada' => $n ? ['id' => (int) $n['id'], 'ficha' => $n['tipo'] !== 'palabra' && !es_nino(), 'ipa' => config('ipa') ? $n['ipa'] : '', 'clase' => $n['clase'], 'nivel' => $n['nivel'],
            'funcion' => $n['funcion'], 'sinonimos' => $n['sinonimos'], 'antonimos' => $n['antonimos'], 'nota' => $n['nota'], 'acepciones' => $n['acepciones']] : null]);
}

function mi_lectura(): array { return fila('SELECT * FROM lecturas WHERE id=? AND usuario_id=?', [numero('lectura'), yo()['id']]) ?? no_existe(); }

function ruta_comprobar() {
    $l = mi_lectura(); $id = numero('ejercicio');
    if ($l['terminada']) error_web(409, t('Esta lectura ya terminó.'));
    foreach (ejercicios_de($l) as $ej) if ((int) $ej['id'] === $id) {
        if (dato('respuesta', 1500) === '') error_web(422, t('Escriba o elija una respuesta.'));
        json_salida(responder($l, $ej, dato('respuesta', 1500)));
    }
    no_existe();
}
function ruta_terminar() {
    $l = mi_lectura();
    if (!$l['terminada']) {
        foreach (ejercicios_de($l) as $ej) responder($l, $ej, dato('p' . $ej['id'], 1500));
        terminar_lectura($l, numero('segundos'));
    }
    ir('resultado', ['lectura' => $l['id']]);
}
function ruta_resultado() {
    $l = mi_lectura(); if (!$l['terminada']) $l['clase'] === 'practica' ? ir('practica', ['lectura' => $l['id']]) : ir('leer', ['id' => $l['texto_id']]);
    vista('resultado', ['titulo' => t('Resultado'), 'l' => $l, 'resp' => filas('SELECT r.*,j.tipo FROM respuestas r LEFT JOIN ejercicios j ON j.id=r.ejercicio_id WHERE r.lectura_id=? ORDER BY r.id', [$l['id']])]);
}

function ruta_diagnostico() {
    if (es_nino()) no_existe();
    $q = array_map('leer_ejercicio', filas("SELECT * FROM ejercicios WHERE uso='diagnostico' AND activo=1 ORDER BY nivel,orden"));
    vista('diagnostico', ['titulo' => t('Prueba de nivel'), 'preguntas' => $q]);
}
function ruta_diagnostico_ok() {
    if (es_nino()) no_existe();
    $por = [];
    foreach (filas("SELECT * FROM ejercicios WHERE uso='diagnostico' AND activo=1") as $q) {
        $q = leer_ejercicio($q);
        $por[$q['nivel']] = ($por[$q['nivel']] ?? 0) + (int) tipos_ejercicio()[$q['tipo']]['acierta']($q['datos'], dato('p' . $q['id'], 400));
    }
    ksort($por);
    $n = calcular_diagnostico($por);
    insertar('diagnosticos', ['usuario_id' => yo()['id'], 'nivel' => $n, 'detalle' => json_encode($por)]);
    guardar_perfil((int) yo()['perfil_id'], ['nivel_lectura' => $n, 'nivel_vocabulario' => $n, 'nivel_ejercicios' => $n]);
    aviso(t('Su nivel estimado es %s. Las lecturas recomendadas ya lo tienen en cuenta.', $n));
    ir('inicio');
}
