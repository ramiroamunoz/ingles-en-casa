<?php
// Opciones, perfiles y versiones. Prioridad: valor del perfil y, si no hay, valor general.

function sincronizar_catalogo(): void {
    $orden = 0; $cat = require RAIZ . '/app/configuracion/catalogo.php';
    foreach ($cat as $clave => [$grupo, $et, $ay, $tipo, $vals, $def]) {
        consulta('INSERT INTO opciones (clave,grupo,etiqueta,ayuda,tipo,valores,defecto,orden) VALUES (?,?,?,?,?,?,?,?)
            ON DUPLICATE KEY UPDATE grupo=VALUES(grupo),etiqueta=VALUES(etiqueta),ayuda=VALUES(ayuda),tipo=VALUES(tipo),valores=VALUES(valores),defecto=VALUES(defecto),orden=VALUES(orden)',
            [$clave, $grupo, $et, $ay, $tipo, json_encode($vals, JSON_UNESCAPED_UNICODE), json_encode($def), $orden++]);
    }
}

function opciones(): array {
    static $o = null;
    if ($o === null) {
        $o = [];
        foreach (filas('SELECT * FROM opciones ORDER BY orden') as $f) {
            $v = json_decode($f['valores'] ?? 'null', true);
            $f['valores'] = match ($v) {
                'temas' => array_column(filas('SELECT id,nombre FROM temas t WHERE activo=1 AND ' . mi_espacio('t') . ' ORDER BY nombre'), 'nombre', 'id'),
                'habilidades' => array_diff_key(HABILIDADES, ['gramatical' => 1] + HABILIDADES_ACAD),
                'categorias' => array_column(filas('SELECT id,nombre FROM categorias c WHERE activo=1 AND ' . mi_espacio('c') . ' ORDER BY nombre'), 'nombre', 'id'),
                'origenes' => ORIGENES, 'escalones' => ESCALONES, 'documentos' => DOCUMENTOS, 'habilidades_acad' => HABILIDADES_ACAD,
                'disciplinas' => lista_disciplinas(),
                'ejercicios' => array_map(fn($x) => $x['nombre'], tipos_ejercicio()),
                'modalidades' => array_map(fn($x) => $x['nombre'], modalidades()),
                default => $v,
            };
            $f['defecto'] = json_decode($f['defecto'], true);
            $o[$f['clave']] = $f;
        }
    }
    return $o;
}

function valores_perfil(int $perfil): array {
    $r = array_map(fn($o) => $o['defecto'], opciones());
    foreach (filas('SELECT clave,valor FROM perfil_valores WHERE perfil_id=?', [$perfil]) as $f)
        if (isset($r[$f['clave']]) || array_key_exists($f['clave'], $r)) $r[$f['clave']] = json_decode($f['valor'], true);
    return $r;
}

function config(string $clave) {
    static $v = null;
    $v ??= valores_perfil((int) yo()['perfil_id']);
    return $v[$clave];
}

/** Convierte lo que llega del formulario en un valor permitido. Lo que no es válido vuelve al inicial. */
function limpiar_valor(array $o, $v) {
    switch ($o['tipo']) {
        case 'si_no': return (bool) $v;
        case 'nivel': return in_array($v, NIVELES, true) ? $v : $o['defecto'];
        case 'numero': return max($o['valores']['min'], min($o['valores']['max'], is_scalar($v) ? (int) $v : $o['defecto']));
        case 'una': return is_string($v) && isset($o['valores'][$v]) ? $v : $o['defecto'];
        case 'varias': return array_values(array_filter(is_array($v) ? $v : [], fn($x) => is_scalar($x) && isset($o['valores'][$x])));
    }
    if ($o['tipo'] === 'lista') {
        preg_match_all('/\d+/', is_string($v) ? $v : (is_array($v) ? implode(',', array_filter($v, 'is_scalar')) : ''), $m);
        $n = array_values(array_unique(array_filter(array_map('intval', $m[0]), fn($x) => $x >= $o['valores']['min'] && $x <= $o['valores']['max'])));
        sort($n);
        return $n ? array_slice($n, 0, 12) : $o['defecto'];
    }
    return $o['defecto'];
}

function guardar_perfil(int $perfil, array $nuevos): void {
    $antes = valores_perfil($perfil);
    if ($antes == array_merge($antes, $nuevos)) return;
    en_transaccion(function () use ($perfil, $antes, $nuevos) {
        insertar('perfil_versiones', ['perfil_id' => $perfil, 'valores' => json_encode($antes, JSON_UNESCAPED_UNICODE)]);
        foreach ($nuevos as $k => $v)
            consulta('INSERT INTO perfil_valores (perfil_id,clave,valor) VALUES (?,?,?) ON DUPLICATE KEY UPDATE valor=VALUES(valor)', [$perfil, $k, json_encode($v)]);
        if (isset($nuevos['nivel_lectura']) && $nuevos['nivel_lectura'] !== $antes['nivel_lectura'])
            consulta('INSERT INTO historial_nivel (usuario_id,nivel) SELECT usuario_id,? FROM perfiles WHERE id=?', [$nuevos['nivel_lectura'], $perfil]);
        // Se conservan las 30 versiones más recientes.
        $viejas = columna('SELECT id FROM perfil_versiones WHERE perfil_id=? ORDER BY id DESC LIMIT 1000 OFFSET 30', [$perfil]);
        foreach ($viejas as $id) consulta('DELETE FROM perfil_versiones WHERE id=?', [$id]);
    });
}
