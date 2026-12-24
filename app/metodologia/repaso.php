<?php
// Repaso espaciado: qué palabras tocan hoy, con qué ejercicio, y cuándo vuelven.

/** Cada archivo de modalidades/ es una forma de repasar. «armar» devuelve los datos del ejercicio, o null si la palabra no sirve para él. */
function modalidades(): array {
    static $m = null;
    if ($m === null) foreach (glob(__DIR__ . '/modalidades/*.php') as $f) $m[basename($f, '.php')] = require $f;
    return $m;
}

const SQL_PENDIENTE = "d.usuario_id=? AND d.estado<>'conocida' AND d.significado<>''";

function contar_repaso(int $u): array {
    $f = fila('SELECT SUM(repasada IS NOT NULL AND (proximo IS NULL OR proximo<=CURDATE())) AS toca, SUM(repasada IS NULL) AS nuevas, MIN(IF(repasada IS NOT NULL AND proximo>CURDATE(),proximo,NULL)) AS siguiente
        FROM diccionario_personal d WHERE ' . SQL_PENDIENTE, [$u]);
    return ['toca' => (int) $f['toca'], 'nuevas' => (int) $f['nuevas'], 'siguiente' => $f['siguiente']];
}

/** Mezcla repaso y palabras nuevas según la proporción configurada; si faltan de un grupo, completa con el otro. */
function elegir_palabras(array $solo = [], ?int $total = null, ?int $prop = null): array {
    $u = (int) yo()['id']; $total ??= config('repaso_cantidad'); $prop ??= config('repaso_nuevas'); if ($solo) $total = count($solo);
    $base = 'SELECT d.*, n.tipo, n.formas, n.clase FROM diccionario_personal d LEFT JOIN entradas n ON n.id=d.entrada_id AND n.activo=1 WHERE ' . SQL_PENDIENTE;
    if ($solo) {
        $m = implode(',', array_fill(0, count($solo), '?'));
        return filas("$base AND d.id IN ($m) LIMIT $total", [$u, ...$solo]);
    }
    $toca = filas("$base AND d.repasada IS NOT NULL AND (d.proximo IS NULL OR d.proximo<=CURDATE()) ORDER BY d.proximo, d.fallos DESC, d.id LIMIT $total", [$u]);
    $nuevas = filas("$base AND d.repasada IS NULL ORDER BY d.id LIMIT $total", [$u]);
    $cn = min(count($nuevas), (int) round($total * $prop / 100));
    $cr = min(count($toca), $total - $cn);
    // Con 0 % no entra ninguna nueva, aunque sobre lugar.
    if ($prop > 0) $cn = min(count($nuevas), $total - $cr);
    $r = [...array_slice($toca, 0, $cr), ...array_slice($nuevas, 0, $cn)];
    shuffle($r);
    return $r;
}

function crear_sesion(array $solo = [], ?int $total = null, ?int $prop = null): ?int {
    $p = elegir_palabras($solo, $total, $prop);
    if (!$p) return null;
    $elegidas = array_intersect_key(modalidades(), array_flip(config('repaso_modalidades'))) ?: modalidades();
    if (es_nino()) $elegidas = array_filter($elegidas, fn($m) => $m['ninos']) ?: array_filter(modalidades(), fn($m) => $m['ninos']);
    $cola = []; $usos = array_fill_keys(array_keys($elegidas), 0);
    // La asociación reúne cuatro palabras en un solo ejercicio.
    if (isset($elegidas['asociar']) && count($p) >= 4 && ($a = $elegidas['asociar']['armar'](array_slice($p, 0, 4)))) {
        $cola[] = ['m' => 'asociar', 'd' => $a]; $p = array_slice($p, 4);
    }
    unset($elegidas['asociar']);
    foreach ($p as $w) $cola[] = armar_item($w, $elegidas, $usos);
    return insertar('sesiones_repaso', ['usuario_id' => yo()['id'], 'cola' => json_encode($cola, JSON_UNESCAPED_UNICODE)]);
}

/** Escoge la modalidad menos usada hasta ahora entre las que admite la palabra. Las más exigentes esperan a que haya un primer acierto. */
function armar_item(array $w, array $elegidas, array &$usos): array {
    $op = array_keys($elegidas); shuffle($op);
    usort($op, fn($a, $b) => $usos[$a] <=> $usos[$b]);
    foreach ([true, false] as $prudente) foreach ($op as $k) {
        if ($prudente && $elegidas[$k]['exigente'] && (int) $w['aciertos'] === 0) continue;
        if (($d = $elegidas[$k]['armar']($w)) !== null) { $usos[$k]++; return ['m' => $k, 'd' => $d]; }
    }
    return ['m' => 'recordar', 'd' => modalidades()['recordar']['armar']($w)];
}

/** Guarda el resultado de una palabra y calcula la próxima fecha. */
function anotar_repaso(int $sesion, int $palabra, string $modalidad, bool $bien): void {
    $w = fila('SELECT * FROM diccionario_personal WHERE id=? AND usuario_id=?', [$palabra, yo()['id']]);
    if (!$w) return;
    $primera = !valor('SELECT id FROM repasos WHERE sesion_id=? AND palabra_id=? LIMIT 1', [$sesion, $palabra]);
    insertar('repasos', ['usuario_id' => yo()['id'], 'sesion_id' => $sesion, 'palabra_id' => $palabra, 'termino' => $w['termino'], 'modalidad' => $modalidad, 'correcta' => (int) $bien]);
    if (!$primera) return; // El segundo intento del día ayuda a fijarla, pero no cambia la fecha.
    consulta('UPDATE diccionario_personal SET repasada=NOW(), aciertos=aciertos+?, fallos=fallos+? WHERE id=?', [(int) $bien, (int) !$bien, $palabra]);
    [$paso, $dias] = siguiente_paso((int) $w['paso'], $bien, config('repaso_intervalos'), config('repaso_fallo'));
    if ($dias === null) consulta("UPDATE diccionario_personal SET estado='conocida', aprendida=NOW(), paso=?, proximo=NULL WHERE id=?", [$paso, $palabra]);
    else consulta("UPDATE diccionario_personal SET estado='aprendiendo', paso=?, proximo=CURDATE() + INTERVAL ? DAY WHERE id=?", [$paso, $dias, $palabra]);
}

/** Devuelve [paso nuevo, días hasta el próximo repaso]; null en días significa que ya superó todos los intervalos. */
function siguiente_paso(int $paso, bool $bien, array $int, string $fallo): array {
    if ($bien) return $paso >= count($int) ? [$paso, null] : [$paso + 1, $int[$paso]];
    $p = $fallo === 'retroceder' ? max(0, min($paso, count($int)) - 2) : 0;
    return [$p + 1, $int[$p]];
}

/** Fichas del módulo que la persona aún no guardó, empezando por las de su nivel. */
function fichas_sin_guardar(string $modulo, int $cuantas): array {
    $cond = $modulo === 'academico' ? "n.academica<>''" : 'n.tipo IN (' . ($modulo === 'expresiones' ? "'expresion','conector'" : "'phrasal'") . ") AND (n.academica='' OR n.uso<>'' OR n.estructura<>'')";
    $niv = indice_nivel($modulo === 'academico' ? config('acad_nivel') : rtrim(config('nivel_vocabulario'), '+'));
    $f = filas("SELECT n.id,n.termino,n.nivel,(SELECT significado FROM acepciones a WHERE a.entrada_id=n.id ORDER BY orden,id LIMIT 1) AS significado FROM entradas n
        WHERE n.activo=1 AND $cond AND " . mi_espacio('n') . ' AND NOT EXISTS (SELECT 1 FROM diccionario_personal d WHERE d.usuario_id=? AND d.termino=n.termino)', [yo()['id']]);
    $f = array_values(array_filter($f, fn($x) => (string) $x['significado'] !== ''));
    usort($f, fn($a, $b) => abs(indice_nivel($a['nivel']) - $niv) <=> abs(indice_nivel($b['nivel']) - $niv) ?: $a['id'] <=> $b['id']);
    return array_slice($f, 0, $cuantas);
}
/** Las guarda en el diccionario personal y devuelve sus números para repasarlas. */
function guardar_fichas_nuevas(string $modulo, int $cuantas): array {
    return array_map(function ($x) {
        guardar_en_diccionario($x['termino'], $x['significado'], (int) $x['id'], null);
        return (int) valor('SELECT id FROM diccionario_personal WHERE usuario_id=? AND termino=?', [yo()['id'], $x['termino']]);
    }, fichas_sin_guardar($modulo, $cuantas));
}
