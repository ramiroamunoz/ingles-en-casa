<?php
// Textos, palabras y diccionario personal.

function texto_visible(int $id): ?array {
    $x = fila('SELECT x.*, t.nombre AS tema, d.nombre AS disciplina FROM textos x LEFT JOIN temas t ON t.id=x.tema_id LEFT JOIN disciplinas d ON d.id=x.disciplina_id WHERE x.id=? AND ' . mi_texto('x'), [$id]);
    if (!$x) return null;
    if ($x['modulo'] === 'academico' && es_nino()) return null;
    if (puede_editar_contenido($x)) return $x;
    if ($x['estado'] !== 'publicado' || !in_array($x['grupo'], grupos_visibles(), true)) return null;
    return $x;
}
/** Cada edad ve los textos de su grupo y de los menores. */
function grupos_visibles(): array {
    return array_slice(array_keys(GRUPOS), 0, array_search(yo()['grupo'], array_keys(GRUPOS)) + 1);
}

function contar_palabras(string $s): int { return preg_match_all("/[\p{L}\p{N}]+(?:['’\-][\p{L}\p{N}]+)*/u", $s); }

/** «ripe=maduro; stall=puesto» → ['ripe'=>'maduro', ...] */
function leer_glosario(string $s): array {
    $r = [];
    foreach (preg_split('/[;\n]/', $s) as $p) {
        [$a, $b] = array_pad(explode('=', $p, 2), 2, '');
        if (trim($a) !== '' && trim($b) !== '') $r[normalizar($a)] = trim($b);
    }
    return $r;
}

function entradas_de_texto(int $id): array {
    return filas('SELECT n.*, d.estado AS mi_estado,
        (SELECT a.significado FROM acepciones a WHERE a.entrada_id=n.id ORDER BY a.orden,a.id LIMIT 1) AS significado
        FROM texto_entradas x JOIN entradas n ON n.id=x.entrada_id AND n.activo=1
        LEFT JOIN diccionario_personal d ON d.usuario_id=? AND d.termino=n.termino
        WHERE x.texto_id=? ORDER BY n.termino', [yo()['id'], $id]);
}

function formas(array $n): array { return array_unique(array_filter([mb_strtolower($n['termino']), ...array_map('mb_strtolower', json_decode($n['formas'], true) ?: [])])); }

/** Convierte un párrafo en HTML con cada palabra consultable y las palabras clave resaltadas. $marcas viene de detectar(). */
function pintar_parrafo(string $p, array $entradas, array $marcas = [], ?int $corte = null): string {
    $mapa = []; $corte ??= indice_nivel(rtrim(config('nivel_vocabulario'), '+'));
    foreach ($entradas as $n) foreach (formas($n) as $f) $mapa[str_replace('’', "'", $f)] ??= $n;
    uksort($mapa, fn($a, $b) => mb_strlen($b) <=> mb_strlen($a));
    $alt = implode('|', array_map(fn($f) => str_replace("'", "['’]", preg_quote($f, '~')), array_keys($mapa)));
    $palabra = curso('palabra'); $ant = curso('elide') ? '\p{L}\-' : "\p{L}'’\-"; // En «l'amico» hay dos palabras.
    $re = '~' . ($alt ? "(?<![$ant])(?<clave>$alt)(?![\p{L}])|" : '') . "(?<suelta>$palabra)~iu";
    $h = ''; $pos = 0;
    preg_match_all($re, $p, $m, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
    foreach ($m as $x) {
        [$s, $o] = $x[0];
        $h .= e(substr($p, $pos, $o - $pos));
        $pos = $o + strlen($s);
        $n = ($x['clave'][1] ?? -1) >= 0 ? $mapa[str_replace('’', "'", mb_strtolower($s))] ?? null : null;
        $tm = []; foreach ($marcas as $k) if ($o < $k[0] + $k[1] && $o + strlen($s) > $k[0]) $tm[$k[2]] = 1;
        $dm = $tm ? ' data-m="' . implode(' ', array_keys($tm)) . '"' : '';
        if ($n && empty($n['oculta']) && indice_nivel($n['nivel']) >= $corte)
            $h .= '<span role="button" tabindex="0" class="clave ' . e($n['mi_estado'] ?? 'sin') . '" data-e="' . (int) $n['id'] . '"' . $dm . '>' . e($s) . '</span>';
        elseif ($n) $h .= '<span class="w" data-e="' . (int) $n['id'] . '"' . $dm . '>' . e($s) . '</span>';
        else $h .= '<span class="w"' . $dm . '>' . e($s) . '</span>';
    }
    return $h . e(substr($p, $pos));
}

function entrada_visible(int $id): ?array {
    $n = fila('SELECT * FROM entradas n WHERE id=? AND activo=1 AND ' . mi_espacio('n'), [$id]);
    return $n ? completar_entrada($n) : null;
}
function completar_entrada(array $n): array {
    $n['acepciones'] = filas('SELECT id,significado,contexto FROM acepciones WHERE entrada_id=? ORDER BY orden,id', [$n['id']]);
    $ej = filas('SELECT j.acepcion_id,j.ingles,j.espanol FROM ejemplos j JOIN acepciones a ON a.id=j.acepcion_id WHERE a.entrada_id=? ORDER BY j.id', [$n['id']]);
    foreach ($n['acepciones'] as &$a) $a['ejemplos'] = array_values(array_filter($ej, fn($j) => $j['acepcion_id'] === $a['id']));
    return $n;
}
function buscar_entrada(string $w): ?array {
    $w = str_replace('’', "'", mb_strtolower($w));
    $n = fila('SELECT * FROM entradas n WHERE activo=1 AND termino=? AND ' . mi_espacio('n') . ' ORDER BY espacio_id DESC LIMIT 1', [$w])
      ?? fila('SELECT * FROM entradas n WHERE activo=1 AND formas LIKE ? AND ' . mi_espacio('n') . ' LIMIT 1',
              ['%' . addcslashes(json_encode($w, JSON_UNESCAPED_UNICODE), '%_\\') . '%']);
    return $n ? completar_entrada($n) : null;
}

function guardar_en_diccionario(string $termino, string $significado, ?int $entrada, ?int $texto): void {
    consulta('INSERT INTO diccionario_personal (usuario_id,entrada_id,texto_id,termino,significado) VALUES (?,?,?,?,?)
        ON DUPLICATE KEY UPDATE entrada_id=COALESCE(entrada_id,VALUES(entrada_id)), significado=IF(significado=\'\',VALUES(significado),significado)',
        [yo()['id'], $entrada, $texto, mb_substr($termino, 0, 80), mb_substr($significado, 0, 255)]);
}

// ---------- Formato de lectura en texto simple (instalación e importación) ----------

function interpretar_lectura(string $s): array {
    $s = str_replace("\r", '', $s);
    $r = ['meta' => [], 'EN' => '', 'ES' => '', 'GLOSARIO' => '', 'DIBUJOS' => '', 'VOCABULARIO' => '', 'PREGUNTAS' => '', 'ORACIONES' => '', 'BIBLIOGRAFIA' => ''];
    $partes = preg_split('/^== *([A-Z]+) *$/m', $s, -1, PREG_SPLIT_DELIM_CAPTURE);
    foreach (explode("\n", $partes[0]) as $l)
        if (preg_match('/^(\w+): *(.*)$/u', trim($l), $m)) $r['meta'][$m[1]] = trim($m[2]);
    for ($i = 1; $i < count($partes); $i += 2) $r[$partes[$i]] = trim($partes[$i + 1]);
    return $r;
}

function interpretar_preguntas(string $s): array {
    $r = [];
    foreach (preg_split('/\n\s*\n/', trim($s), -1, PREG_SPLIT_NO_EMPTY) as $b) {
        $l = explode("\n", trim($b));
        if (!preg_match('/^\[(\w+)\|(\w+)(?:\|([ABC][12]))?\] *(.+)$/u', $l[0], $m)) throw new RuntimeException(t('Pregunta sin encabezado [habilidad|tipo]: %s', mb_substr($l[0], 0, 60)));
        array_shift($l);
        if (!isset(tipos_ejercicio()[$m[2]], HABILIDADES[$m[1]])) throw new RuntimeException(t('Habilidad o tipo de pregunta desconocido: %s', "$m[1]|$m[2]"));
        $exp = ''; $cuerpo = [];
        foreach ($l as $x) { if (str_starts_with($x, '>>')) $exp .= "\n" . trim(substr($x, 2)); elseif (str_starts_with($x, '>')) $exp .= trim(substr($x, 1)); else $cuerpo[] = trim($x); }
        $d = (tipos_ejercicio()[$m[2]]['desde_texto'])(implode("\n", $cuerpo));
        if ($d === null) throw new RuntimeException("Pregunta mal escrita: $m[4]");
        $r[] = ['habilidad' => $m[1], 'tipo' => $m[2], 'enunciado' => $m[4], 'datos' => json_encode($d, JSON_UNESCAPED_UNICODE), 'explicacion' => $exp] + ($m[3] !== '' ? ['nivel' => $m[3]] : []);
    }
    return $r;
}

/** Línea: término | ipa | clase | nivel | formas | significado | ejemplo = traducción | sinónimos | antónimos | nota */
function importar_vocabulario(string $s, ?int $espacio): array {
    $ids = [];
    foreach (array_filter(array_map('trim', explode("\n", $s))) as $l) {
        $c = array_pad(array_map('trim', explode('|', $l)), 10, '');
        $term = mb_strtolower($c[0]);
        $ya = valor('SELECT id FROM entradas WHERE termino=? AND espacio_id <=> ?', [$term, $espacio]);
        if ($ya) { $ids[] = (int) $ya; continue; }
        if ($c[5] === '') throw new RuntimeException("Falta el significado de: $term");
        $id = insertar('entradas', ['espacio_id' => $espacio, 'termino' => $term, 'ipa' => $c[1], 'clase' => $c[2], 'nivel' => $c[3] ?: 'A1',
            'tipo' => ['phrasal verb' => 'phrasal', 'verbo con partícula' => 'phrasal', 'expresión' => 'expresion', 'conector' => 'conector'][$c[2]] ?? 'palabra',
            'formas' => json_encode(array_values(array_filter(array_map('trim', explode(',', $c[4])))), JSON_UNESCAPED_UNICODE),
            'sinonimos' => $c[7], 'antonimos' => $c[8], 'nota' => $c[9]]);
        $a = insertar('acepciones', ['entrada_id' => $id, 'significado' => $c[5]]);
        [$en, $es] = array_pad(array_map('trim', explode(' = ', $c[6], 2)), 2, '');
        if ($en !== '') insertar('ejemplos', ['acepcion_id' => $a, 'ingles' => $en, 'espanol' => $es]);
        $ids[] = $id;
    }
    return $ids;
}

function importar_lectura(string $s, ?int $espacio, string $estado = 'publicado'): int {
    $r = interpretar_lectura($s); $m = $r['meta'];
    if (trim($r['ES']) !== '' && count(parrafos($r['EN'])) !== count(parrafos($r['ES']))) throw new RuntimeException(t('la traducción no tiene los mismos párrafos que el texto'));
    $tema = empty($m['tema']) ? null : (valor('SELECT id FROM temas WHERE nombre=? AND espacio_id <=> ?', [$m['tema'], $espacio])
        ?: insertar('temas', ['nombre' => $m['tema'], 'espacio_id' => $espacio]));
    $acad = !empty($m['doc']); $or = interpretar_oraciones($r['ORACIONES'], $r['EN']);
    $id = insertar('textos', ['espacio_id' => $espacio, 'tema_id' => $tema, 'modulo' => $acad ? 'academico' : 'general', 'doc' => $m['doc'] ?? '', 'escalon' => $m['escalon'] ?? '', 'disciplina_id' => $acad ? disciplina_id($m['disciplina'] ?? '', $espacio) : null, 'bibliografia' => $r['BIBLIOGRAFIA'] ?: null, 'titulo' => $m['titulo'], 'nivel' => $m['nivel'],
        'grupo' => $m['grupo'] ?? 'adolescentes', 'tipo' => $m['tipo'] ?? 'relato', 'cuerpo' => $r['EN'], 'traduccion' => $r['ES'],
        'glosario' => $r['GLOSARIO'], 'dibujos' => $r['DIBUJOS'], 'palabras' => contar_palabras($r['EN']),
        'origen' => $m['origen'] ?? 'propio', 'autor' => $m['autor'] ?? '', 'licencia' => $m['licencia'] ?? '', 'referencia' => $m['referencia'] ?? '', 'estado' => $estado, 'portada' => isset(PORTADAS[$m['portada'] ?? '']) ? $m['portada'] : '']);
    foreach (array_unique(importar_vocabulario($r['VOCABULARIO'], $espacio)) as $n) consulta('INSERT INTO texto_entradas VALUES (?,?)', [$id, $n]);
    foreach (interpretar_preguntas($r['PREGUNTAS']) as $o => $q) insertar('ejercicios', ['nivel' => $m['nivel']] + $q + ['texto_id' => $id, 'orden' => $o]);
    guardar_oraciones($id, $or); if ($acad) vincular_vocabulario($id);
    return $id;
}

function importar_diagnostico(): void {
    foreach (explode('=====', file_get_contents(datos_curso('diagnostico.txt'))) as $b) {
        [$niv, $resto] = explode("\n", trim($b), 2);
        foreach (interpretar_preguntas($resto) as $o => $q) insertar('ejercicios', ['nivel' => trim($niv)] + $q + ['uso' => 'diagnostico', 'orden' => $o]);
    }
}
