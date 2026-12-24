<?php
// Tipos de ejercicio, elección de preguntas, calificación y ajuste del nivel.

/** Cada archivo de ejercicios/ es una modalidad. Para agregar una, basta con crear otro archivo. */
function tipos_ejercicio(): array {
    static $t = null;
    if ($t === null) foreach (glob(__DIR__ . '/ejercicios/*.php') as $f) $t[basename($f, '.php')] = require $f;
    return $t;
}

/** Iguala mayúsculas, espacios, apóstrofos y puntuación final para comparar respuestas escritas. */
function normalizar(string $s): string {
    $s = str_replace(['’', '‘', '´', '`'], "'", mb_strtolower($s)); if ($f = curso('igualar')) $s = $f($s);
    return trim(preg_replace('/\s+/', ' ', preg_replace('/[.,;:!?"“”]+/u', ' ', $s)));
}

function leer_ejercicio(array $f): array { $f['datos'] = json_decode($f['datos'], true); return $f; }

function elegir_ejercicios(int $texto): array {
    $todos = filas("SELECT id,tipo,habilidad,orden FROM ejercicios WHERE texto_id=? AND activo=1 AND uso='lectura' ORDER BY orden,id", [$texto]);
    $hab = config('habilidades'); $tip = config('ejercicios');
    $sel = array_filter($todos, fn($x) => (!$hab || in_array($x['habilidad'], $hab)) && (!$tip || in_array($x['tipo'], $tip)));
    if (!$sel) $sel = $todos; // La configuración no deja ninguna: se muestran las disponibles.
    $basicas = ['literal', 'lexica', 'contextual'];
    $dif = config('dificultad');
    if ($dif !== 'mixta')
        usort($sel, fn($a, $b) => (in_array($a['habilidad'], $basicas) !== ($dif === 'basica')) <=> (in_array($b['habilidad'], $basicas) !== ($dif === 'basica')) ?: $a['orden'] <=> $b['orden']);
    $sel = array_slice($sel, 0, config('preguntas'));
    usort($sel, fn($a, $b) => $a['orden'] <=> $b['orden']);
    return array_map('intval', array_column($sel, 'id'));
}

/** Lectura en curso o una nueva. */
function abrir_lectura(array $texto): array {
    $l = fila('SELECT * FROM lecturas WHERE usuario_id=? AND texto_id=? AND terminada IS NULL ORDER BY id DESC LIMIT 1', [yo()['id'], $texto['id']]);
    if ($l) {
        $hechas = (int) valor('SELECT COUNT(*) FROM respuestas WHERE lectura_id=?', [$l['id']]);
        if (!$hechas) { // Nada respondido: se aplica la configuración actual.
            $l['ejercicios'] = json_encode($texto['modulo'] === 'academico' ? elegir_academicos((int) $texto['id']) : elegir_ejercicios((int) $texto['id']));
            actualizar('lecturas', ['ejercicios' => $l['ejercicios']], (int) $l['id']);
        }
        return $l;
    }
    $id = insertar('lecturas', ['usuario_id' => yo()['id'], 'texto_id' => $texto['id'], 'titulo' => $texto['titulo'],
        'nivel' => $texto['nivel'], 'ejercicios' => json_encode($texto['modulo'] === 'academico' ? elegir_academicos((int) $texto['id']) : elegir_ejercicios((int) $texto['id'])), 'clase' => $texto['modulo'] === 'academico' ? 'academica' : 'lectura']);
    return fila('SELECT * FROM lecturas WHERE id=?', [$id]);
}

function ejercicios_de(array $lectura): array {
    $ids = json_decode($lectura['ejercicios'], true) ?: [];
    if (!$ids) return [];
    $m = implode(',', array_fill(0, count($ids), '?'));
    $r = array_column(filas("SELECT * FROM ejercicios WHERE id IN ($m) AND activo=1", $ids), null, 'id');
    return array_values(array_map('leer_ejercicio', array_filter(array_map(fn($i) => $r[$i] ?? null, $ids))));
}

/** Califica y guarda. Solo cuenta la primera respuesta de cada pregunta. */
function responder(array $lectura, array $ej, string $resp): array {
    $t = tipos_ejercicio()[$ej['tipo']];
    $bien = $t['acierta']($ej['datos'], $resp, $ej);
    $exp = $lectura['clase'] === 'academica' && config('acad_profundidad') === 'breve' ? strtok($ej['explicacion'], "\n") : str_replace("\n", ' ', $ej['explicacion']);
    if (isset($t['detalle'])) $exp = trim($t['detalle']($ej['datos'], $resp, $ej) . ' ' . $exp);
    consulta('INSERT IGNORE INTO respuestas (usuario_id,lectura_id,ejercicio_id,habilidad,enunciado,respuesta,solucion,explicacion,correcta) VALUES (?,?,?,?,?,?,?,?,?)',
        [yo()['id'], $lectura['id'], $ej['id'], $ej['habilidad'], $ej['enunciado'], mb_substr($t['legible']($ej['datos'], $resp), 0, 1500),
         mb_substr($t['solucion']($ej['datos']), 0, 1500), $exp, (int) $bien]);
    $r = fila('SELECT correcta,solucion,explicacion FROM respuestas WHERE lectura_id=? AND ejercicio_id=?', [$lectura['id'], $ej['id']]);
    return ['correcta' => (bool) $r['correcta'], 'solucion' => $r['solucion'], 'explicacion' => $r['explicacion'], 'abierta' => !empty($t['abierta'])];
}

function terminar_lectura(array $l, int $segundos): void {
    $n = fila('SELECT COUNT(*) n, COALESCE(SUM(correcta),0) b FROM respuestas WHERE lectura_id=?', [$l['id']]);
    $s = consulta('UPDATE lecturas SET terminada=NOW(), segundos=?, aciertos=?, total=? WHERE id=? AND terminada IS NULL',
        [max(0, min(7200, $segundos)), $n['b'], $n['n'], $l['id']]);
    if ($s->rowCount() && $l['clase'] === 'lectura') ajustar_nivel($l['nivel']);
}

function ajustar_nivel(string $nivel): void {
    if (!config('ajuste')) return;
    $mio = config('nivel_lectura');
    // Solo cuentan lecturas del nivel actual (A2 y A2+ se practican con textos A2 o superiores).
    if (rtrim($mio, '+') !== $nivel) return;
    $u = filas('SELECT aciertos,total FROM lecturas WHERE usuario_id=? AND clase=\'lectura\' AND nivel=? AND total>0 AND terminada IS NOT NULL
        AND terminada > COALESCE((SELECT MAX(v.creado) FROM perfil_versiones v WHERE v.perfil_id=?), \'2000-01-01\') ORDER BY terminada DESC, id DESC LIMIT 3',
        [yo()['id'], $nivel, yo()['perfil_id']]);
    if (count($u) < 3) return;
    $p = array_sum(array_column($u, 'aciertos')) / array_sum(array_column($u, 'total'));
    $i = indice_nivel($mio);
    if ($p >= .85 && $i < count(NIVELES) - 1) $i++;
    elseif ($p <= .4 && $i > 0) $i--;
    else return;
    guardar_perfil((int) yo()['perfil_id'], ['nivel_lectura' => NIVELES[$i]]);
    aviso(t('Su nivel de lectura ahora es %s, según sus tres últimas lecturas. Puede cambiarlo en Configuración.', NIVELES[$i]));
}

/** Nivel estimado: el último nivel con 3 de 4 aciertos sin fallar uno anterior; «+» si acertó 2 en el siguiente. */
function calcular_diagnostico(array $porNivel): string {
    $base = ['A1', 'A2', 'B1', 'B2', 'C1', 'C2'];
    $r = 'A1';
    foreach ($base as $i => $n) {
        if (($porNivel[$n] ?? 0) >= 3) { $r = $n; continue; }
        if ($i > 0 && ($porNivel[$n] ?? 0) === 2) $r .= '+';
        break;
    }
    return $r;
}
