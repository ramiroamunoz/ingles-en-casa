<?php
// Ejercicios sueltos por categoría (gramática, preposiciones, conectores...).

function categorias_activas(): array {
    $c = array_column(filas('SELECT id,nombre FROM categorias c WHERE activo=1 AND ' . mi_espacio('c') . ' ORDER BY nombre'), 'nombre', 'id');
    $mias = config('categorias');
    return $mias ? array_filter($c, fn($id) => in_array($id, $mias), ARRAY_FILTER_USE_KEY) : $c;
}

/** Primero lo que nunca se respondió, después lo que se falló la última vez y por último lo acertado. */
function elegir_practica(array $categorias, int $cuantos, string $nivel, array $tipos = []): array {
    if (!$categorias || $cuantos < 1) return [];
    $m = implode(',', array_fill(0, count($categorias), '?'));
    $f = filas("SELECT j.id,j.nivel,j.tipo,j.categoria_id,(SELECT r.correcta FROM respuestas r WHERE r.usuario_id=? AND r.ejercicio_id=j.id ORDER BY r.id DESC LIMIT 1) AS ultima
        FROM ejercicios j WHERE j.uso='practica' AND j.activo=1 AND j.categoria_id IN ($m) AND " . mi_espacio('j'), [yo()['id'], ...array_values($categorias)]);
    $n = indice_nivel(rtrim($nivel, '+'));
    if ($tipos) { $g = array_filter($f, fn($x) => in_array($x['tipo'], $tipos, true)); if ($g) $f = $g; }
    shuffle($f);
    $peso = fn($x) => $x['ultima'] === null ? 0 : ((int) $x['ultima'] ? 2 : 1);
    $lejos = fn($x) => max(0, (int) ceil(abs(indice_nivel($x['nivel']) - $n) / 2) - 1); // El nivel propio y los vecinos valen igual.
    usort($f, fn($a, $b) => $lejos($a) <=> $lejos($b) ?: $peso($a) <=> $peso($b));
    return array_map('intval', array_column(array_slice($f, 0, $cuantos), 'id'));
}

function crear_practica(array $ids, string $titulo): int {
    return insertar('lecturas', ['usuario_id' => yo()['id'], 'texto_id' => null, 'titulo' => mb_substr($titulo, 0, 160), 'nivel' => rtrim(config('nivel_ejercicios'), '+'), 'ejercicios' => json_encode($ids), 'clase' => 'practica']);
}
