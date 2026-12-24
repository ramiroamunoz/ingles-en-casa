<?php
// Constructor de sesiones: convierte unos ajustes en una lista de pasos, y sabe cuándo se cumplió cada uno.

const CONTENIDOS_SESION = ['lectura' => 'Una lectura', 'repaso' => 'Repaso de mis palabras', 'phrasal' => 'Phrasal verbs nuevos', 'expresiones' => 'Expresiones nuevas', 'practica' => 'Ejercicios por categoría', 'academica' => 'Una lectura académica'];
function contenidos_sesion(): array { return es_nino() ? array_intersect_key(CONTENIDOS_SESION, ['lectura' => 1, 'repaso' => 1]) : (academico_activo() ? CONTENIDOS_SESION : array_diff_key(CONTENIDOS_SESION, ['academica' => 1])); }
/** Minutos que toma cada elemento; sirven para repartir la duración. */
const MINUTOS = ['repaso' => .4, 'nueva' => .7, 'practica' => .5, 'pregunta' => .5, 'palabras_por_minuto' => 100];

function ajustes_iniciales(): array {
    return ['duracion' => config('sesion_duracion'), 'nivel' => config('nivel_lectura'), 'contenidos' => es_nino() ? ['lectura', 'repaso'] : ['lectura', 'repaso', 'practica'],
        'extension' => config('extension'), 'ejercicios' => 0, 'nuevas' => 5, 'proporcion' => config('repaso_nuevas'), 'categorias' => [], 'modalidades' => []];
}

/** Lee los ajustes del formulario o de una plantilla y descarta lo que no sea válido. */
function limpiar_ajustes(array $d): array {
    $i = ajustes_iniciales();
    $n = fn($k, $min, $max) => max($min, min($max, is_scalar($d[$k] ?? null) && is_numeric($d[$k]) ? (int) $d[$k] : (int) $i[$k]));
    $l = fn($k, $ok) => array_values(array_filter(is_array($d[$k] ?? null) ? $d[$k] : [], fn($x) => is_scalar($x) && isset($ok[$x])));
    return ['duracion' => $n('duracion', 5, 120), 'nivel' => in_array($d['nivel'] ?? '', NIVELES, true) ? $d['nivel'] : $i['nivel'],
        'contenidos' => $l('contenidos', contenidos_sesion()),
        'extension' => in_array($d['extension'] ?? '', ['corta', 'media', 'libre'], true) ? $d['extension'] : $i['extension'],
        'ejercicios' => $n('ejercicios', 0, 50), 'nuevas' => $n('nuevas', 1, 20), 'proporcion' => $n('proporcion', 0, 100),
        'categorias' => $l('categorias', categorias_activas()), 'modalidades' => $l('modalidades', tipos_ejercicio())];
}

/** Modo automático: decide según lo pendiente, lo que más se falla y el tiempo disponible. Devuelve [ajustes, motivos]. */
function ajustes_automaticos(int $duracion): array {
    $a = ['duracion' => $duracion, 'contenidos' => []] + ajustes_iniciales();
    $c = contar_repaso((int) yo()['id']); $motivos = [];
    if ($c['toca'] + $c['nuevas']) { $a['contenidos'][] = 'repaso'; $motivos[] = t('Palabras esperando repaso: %d.', $c['toca'] + $c['nuevas']); }
    if (!es_nino()) {
        $debil = filas("SELECT c.id,c.nombre,COUNT(*) n,SUM(r.correcta) b FROM respuestas r JOIN ejercicios j ON j.id=r.ejercicio_id JOIN categorias c ON c.id=j.categoria_id
            WHERE r.usuario_id=? AND r.creado > NOW() - INTERVAL 60 DAY GROUP BY c.id,c.nombre HAVING COUNT(*)>=4 AND SUM(r.correcta)/COUNT(*)<0.8 ORDER BY SUM(r.correcta)/COUNT(*) LIMIT 2", [yo()['id']]);
        $debil = array_values(array_filter($debil, fn($x) => isset(categorias_activas()[$x['id']])));
        if ($debil) { $a['categorias'] = array_column($debil, 'id'); $motivos[] = t('Conviene reforzar: %s.', mb_strtolower(implode(', ', array_map(fn($x) => t($x['nombre']), $debil)))); }
        $a['contenidos'][] = 'practica';
        if ($c['toca'] + $c['nuevas'] < 5) { $a['contenidos'][] = 'phrasal'; $motivos[] = t('Tiene pocas palabras en estudio: se agregan phrasal verbs nuevos.'); }
    }
    if ($duracion >= 10 || !$a['contenidos']) { $a['contenidos'][] = 'lectura'; $motivos[] = t('Incluye una lectura de su nivel (%s).', $a['nivel']); }
    return [$a, $motivos];
}

/** Reparte los minutos entre los contenidos elegidos. */
function armar_pasos(array $a): array {
    $u = (int) yo()['id']; $quedan = (float) $a['duracion']; $pasos = []; $cont = $a['contenidos'];
    if (in_array('lectura', $cont, true) && ($x = lectura_para($a))) {
        $min = $x['palabras'] / MINUTOS['palabras_por_minuto'] + config('preguntas') * MINUTOS['pregunta'];
        $pasos['lectura'] = ['tipo' => 'lectura', 'texto' => (int) $x['id'], 'titulo' => $x['titulo'], 'min' => max(1, (int) round($min))];
        $quedan -= $min;
    }
    if (in_array('academica', $cont, true) && ($x = buscar_academicos()[0] ?? null)) {
        $min = $x['palabras'] / 80 + config('acad_preguntas') * MINUTOS['pregunta'];
        $pasos['academica'] = ['tipo' => 'lectura', 'texto' => (int) $x['id'], 'titulo' => $x['titulo'], 'min' => max(1, (int) round($min))]; $quedan -= $min;
    }
    $resto = array_values(array_filter($cont, fn($k) => !in_array($k, ['lectura', 'academica'], true)));
    $parte = $resto ? max(2, $quedan / count($resto)) : 0;
    foreach ($resto as $k) {
        if ($k === 'repaso') {
            $c = contar_repaso($u); $n = min($c['toca'] + ($a['proporcion'] ? $c['nuevas'] : 0), max(4, (int) round($parte / MINUTOS['repaso'])));
            if ($n) $pasos[$k] = ['tipo' => 'repaso', 'n' => $n, 'proporcion' => $a['proporcion'], 'min' => max(1, (int) round($n * MINUTOS['repaso']))];
        } elseif ($k === 'practica') {
            $n = $a['ejercicios'] ?: max(4, (int) round($parte / MINUTOS['practica']));
            $cat = $a['categorias'] ?: array_keys(categorias_activas());
            $ids = elegir_practica($cat, $n, $a['nivel'], $a['modalidades']);
            if ($ids) $pasos[$k] = ['tipo' => 'practica', 'ids' => $ids, 'min' => max(1, (int) round(count($ids) * MINUTOS['practica']))];
        } else {
            $n = min($a['nuevas'], count(fichas_sin_guardar($k, $a['nuevas'])));
            if ($n) $pasos[$k] = ['tipo' => 'nuevas', 'modulo' => $k, 'n' => $n, 'min' => max(1, (int) round($n * MINUTOS['nueva']))];
        }
    }
    // Se empieza por recordar, después lo nuevo y la práctica, y se cierra leyendo.
    return array_values(array_filter(array_map(fn($k) => $pasos[$k] ?? null, ['repaso', 'phrasal', 'expresiones', 'practica', 'lectura', 'academica'])));
}

function lectura_para(array $a): ?array {
    require_once RAIZ . '/app/controladores/estudio.php';
    $n = indice_nivel($a['nivel']); $max = ['corta' => 150, 'media' => 250, 'libre' => PHP_INT_MAX][$a['extension']];
    $temas = config('temas'); $or = config('origenes');
    $t = array_filter(buscar_textos([]), fn($x) => $x['palabras'] <= $max && (!$temas || in_array($x['tema_id'], $temas)) && (!$or || in_array($x['origen'], $or)));
    if (!$t) return null;
    // La menos leída entre las más cercanas al nivel.
    usort($t, fn($x, $y) => min(1, $x['veces']) <=> min(1, $y['veces']) ?: abs(indice_nivel($x['nivel']) - $n) <=> abs(indice_nivel($y['nivel']) - $n) ?: $x['veces'] <=> $y['veces'] ?: $x['id'] <=> $y['id']);
    return $t[0];
}

function sesion_en_curso(): ?array {
    $s = fila('SELECT * FROM sesiones_estudio WHERE usuario_id=? AND terminada IS NULL AND iniciada > NOW() - INTERVAL 2 DAY ORDER BY id DESC LIMIT 1', [yo()['id']]);
    if ($s) $s = revisar_sesion($s);
    return $s && !$s['terminada'] ? $s : null;
}

/** Marca los pasos cumplidos mirando lo que la persona terminó de verdad. */
function revisar_sesion(array $s): array {
    $s['pasos'] = is_array($s['pasos']) ? $s['pasos'] : json_decode($s['pasos'], true);
    if ($s['terminada']) return $s;
    $cambio = false; $u = yo()['id'];
    foreach ($s['pasos'] as &$p) {
        if (!empty($p['hecho'])) continue;
        $ok = match ($p['tipo']) {
            'lectura' => (bool) valor('SELECT id FROM lecturas WHERE usuario_id=? AND texto_id=? AND terminada>=? LIMIT 1', [$u, $p['texto'], $s['iniciada']]),
            'practica' => !empty($p['lectura']) && (bool) valor('SELECT id FROM lecturas WHERE usuario_id=? AND id=? AND terminada IS NOT NULL', [$u, $p['lectura']]),
            default => !empty($p['repaso']) && (bool) valor('SELECT id FROM sesiones_repaso WHERE usuario_id=? AND id=? AND terminada IS NOT NULL', [$u, $p['repaso']]),
        };
        if ($ok) { $p['hecho'] = 1; $cambio = true; }
    }
    unset($p);
    if ($cambio) guardar_pasos($s);
    if (!array_filter($s['pasos'], fn($p) => empty($p['hecho']))) {
        consulta('UPDATE sesiones_estudio SET terminada=NOW() WHERE id=?', [$s['id']]); $s['terminada'] = date('Y-m-d H:i:s');
    }
    return $s;
}
function guardar_pasos(array $s): void { consulta('UPDATE sesiones_estudio SET pasos=? WHERE id=?', [json_encode($s['pasos'], JSON_UNESCAPED_UNICODE), $s['id']]); }

function describir_paso(array $p): string {
    return match ($p['tipo']) {
        'lectura' => t('Leer «%s»', $p['titulo']),
        'repaso' => t('Repasar palabras: %d', $p['n']),
        'practica' => t('Resolver ejercicios: %d', count($p['ids'])),
        'nuevas' => $p['modulo'] === 'phrasal' ? t('Aprender phrasal verbs: %d', $p['n']) : t('Aprender expresiones: %d', $p['n']),
    };
}
