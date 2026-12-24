<?php
function mis_plantillas(): array { return filas('SELECT * FROM plantillas_sesion WHERE usuario_id=? ORDER BY nombre', [yo()['id']]); }

function ruta_sesiones() {
    $p = numero('plantilla') ? fila('SELECT * FROM plantillas_sesion WHERE id=? AND usuario_id=?', [numero('plantilla'), yo()['id']]) ?? no_existe() : null;
    vista('sesiones', ['titulo' => t('Sesión de estudio'), 'a' => $p ? limpiar_ajustes(json_decode($p['ajustes'], true)) : ajustes_iniciales(), 'plantilla' => $p, 'plantillas' => mis_plantillas(), 'abierta' => sesion_en_curso()]);
}
function ruta_sesion_crear() {
    $auto = numero('automatica'); $motivos = [];
    if ($auto) [$a, $motivos] = ajustes_automaticos(max(5, min(120, numero('duracion', 15))));
    elseif ($id = numero('plantilla_usar')) $a = limpiar_ajustes(json_decode((fila('SELECT ajustes FROM plantillas_sesion WHERE id=? AND usuario_id=?', [$id, yo()['id']]) ?? no_existe())['ajustes'], true));
    else {
        $a = limpiar_ajustes($_POST);
        $n = dato('nombre', 80);
        if (dato('accion') === 'guardar') {
            if ($n === '') { aviso(t('Escriba un nombre para guardar la sesión.'), 'mal'); ir('sesiones'); }
            if (!$a['contenidos']) { aviso(t('Elija al menos un contenido.'), 'mal'); ir('sesiones'); }
            consulta('INSERT INTO plantillas_sesion (usuario_id,nombre,ajustes) VALUES (?,?,?) ON DUPLICATE KEY UPDATE ajustes=VALUES(ajustes)', [yo()['id'], $n, json_encode($a)]);
            aviso(t('Sesión guardada. Puede empezarla cuando quiera.')); ir('sesiones');
        }
    }
    if (!$a['contenidos']) { aviso(t('Elija al menos un contenido.'), 'mal'); ir('sesiones'); }
    $pasos = armar_pasos($a);
    if (!$pasos) { aviso(t('No hay contenidos disponibles con esos ajustes. Cambie el nivel, la extensión o las categorías.'), 'mal'); ir('sesiones'); }
    consulta('UPDATE sesiones_estudio SET terminada=NOW() WHERE usuario_id=? AND terminada IS NULL', [yo()['id']]);
    $id = insertar('sesiones_estudio', ['usuario_id' => yo()['id'], 'nombre' => $auto ? t('Sesión automática') : (dato('nombre', 80) ?: t('Sesión de estudio')), 'pasos' => json_encode($pasos, JSON_UNESCAPED_UNICODE)]);
    foreach ($motivos as $m) aviso($m);
    ir('sesion', ['id' => $id]);
}
function mi_sesion_estudio(): array { return revisar_sesion(fila('SELECT * FROM sesiones_estudio WHERE id=? AND usuario_id=?', [numero('id'), yo()['id']]) ?? no_existe()); }
function ruta_sesion() { $s = mi_sesion_estudio(); vista('sesion', ['titulo' => $s['nombre'], 's' => $s]); }

/** Abre el paso indicado; lo crea la primera vez y lo retoma si quedó a medias. */
function ruta_sesion_paso() {
    $s = mi_sesion_estudio(); $i = numero('paso'); $p = $s['pasos'][$i] ?? no_existe();
    if (!empty($p['hecho']) || $s['terminada']) ir('sesion', ['id' => $s['id']]);
    if ($p['tipo'] === 'lectura') ir('leer', ['id' => $p['texto']]);
    if ($p['tipo'] === 'practica') {
        if (empty($p['lectura'])) $s['pasos'][$i]['lectura'] = $p['lectura'] = crear_practica($p['ids'], t('Práctica'));
        guardar_pasos($s); ir('practica', ['lectura' => $p['lectura']]);
    }
    if (empty($p['repaso'])) {
        consulta('UPDATE sesiones_repaso SET terminada=NOW() WHERE usuario_id=? AND terminada IS NULL', [yo()['id']]);
        $r = $p['tipo'] === 'nuevas' ? (($n = guardar_fichas_nuevas($p['modulo'], $p['n'])) ? crear_sesion($n) : null) : crear_sesion([], $p['n'], $p['proporcion']);
        if (!$r) { $s['pasos'][$i]['hecho'] = 1; guardar_pasos($s); aviso(t('Ese paso ya no tenía contenido pendiente.')); ir('sesion', ['id' => $s['id']]); }
        $s['pasos'][$i]['repaso'] = $p['repaso'] = $r; guardar_pasos($s);
    }
    ir('repasar', ['s' => $p['repaso']]);
}
function ruta_sesion_cerrar() {
    consulta('UPDATE sesiones_estudio SET terminada=NOW() WHERE id=? AND usuario_id=? AND terminada IS NULL', [numero('id'), yo()['id']]);
    aviso(t('Sesión cerrada.')); ir('sesiones');
}
function ruta_plantilla_borrar() { consulta('DELETE FROM plantillas_sesion WHERE id=? AND usuario_id=?', [numero('id'), yo()['id']]); aviso(t('Sesión guardada borrada.')); ir('sesiones'); }

// ---------- Práctica por categoría ----------
function ruta_practicar() {
    if (es_nino()) no_existe();
    $c = categorias_activas();
    $d = $c ? array_column(filas("SELECT j.categoria_id,COUNT(*) total,SUM((SELECT r.correcta FROM respuestas r WHERE r.usuario_id=? AND r.ejercicio_id=j.id ORDER BY r.id DESC LIMIT 1)=1) bien
        FROM ejercicios j WHERE j.uso='practica' AND j.activo=1 AND " . mi_espacio('j') . ' GROUP BY j.categoria_id', [yo()['id']]), null, 'categoria_id') : [];
    vista('practicar', ['titulo' => t('Práctica'), 'categorias' => $c, 'datos' => $d]);
}
function ruta_practica_iniciar() {
    if (es_nino()) no_existe();
    $c = categorias_activas(); $id = numero('categoria');
    $cat = $id && isset($c[$id]) ? [$id] : array_keys($c);
    $ids = elegir_practica($cat, config('practica_cantidad'), config('nivel_ejercicios'));
    if (!$ids) { aviso(t('Esa categoría todavía no tiene ejercicios.'), 'mal'); ir('practicar'); }
    ir('practica', ['lectura' => crear_practica($ids, $id && isset($c[$id]) ? t('Práctica') . ': ' . t($c[$id]) : t('Práctica'))]);
}
function ruta_practica() {
    require_once RAIZ . '/app/controladores/estudio.php';
    $l = mi_lectura(); if ($l['clase'] !== 'practica') no_existe();
    if ($l['terminada']) ir('resultado', ['lectura' => $l['id']]);
    vista('practica', ['titulo' => $l['titulo'], 'lectura' => $l, 'ejercicios' => ejercicios_de($l),
        'hechas' => array_column(filas('SELECT ejercicio_id,respuesta,solucion,explicacion,correcta FROM respuestas WHERE lectura_id=?', [$l['id']]), null, 'ejercicio_id')]);
}
