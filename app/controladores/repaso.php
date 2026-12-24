<?php
function sesion_abierta(): ?array { return fila('SELECT * FROM sesiones_repaso WHERE usuario_id=? AND terminada IS NULL AND iniciada > NOW() - INTERVAL 1 DAY ORDER BY id DESC LIMIT 1', [yo()['id']]); }

function ruta_repaso() {
    vista('repaso', ['titulo' => t('Repaso'), 'c' => contar_repaso((int) yo()['id']), 'abierta' => sesion_abierta(),
        'dificiles' => filas("SELECT id,termino,significado,fallos,aciertos FROM diccionario_personal WHERE usuario_id=? AND fallos>0 AND estado<>'conocida' ORDER BY CAST(fallos AS SIGNED)-CAST(aciertos AS SIGNED) DESC, fallos DESC LIMIT 8", [yo()['id']])]);
}
function ruta_repaso_iniciar() {
    if (numero('seguir') && ($a = sesion_abierta())) ir('repasar', ['s' => $a['id']]);
    consulta('UPDATE sesiones_repaso SET terminada=NOW() WHERE usuario_id=? AND terminada IS NULL', [yo()['id']]);
    $id = crear_sesion();
    if (!$id) { aviso(t('Hoy no tiene palabras para repasar.'), 'mal'); ir('repaso'); }
    ir('repasar', ['s' => $id]);
}
/** Guarda fichas nuevas del nivel propio y empieza a repasarlas. */
function ruta_estudiar_nuevas() {
    if (es_nino()) no_existe();
    $ids = guardar_fichas_nuevas($m = opcion('modulo', ['phrasal', 'expresiones', 'academico'], 'phrasal'), 5);
    if (!$ids) { aviso(t('Ya guardó todas las fichas de este módulo.')); $m === 'academico' ? ir('academico_diccionario') : ir('fichas', ['modulo' => $m]); }
    consulta('UPDATE sesiones_repaso SET terminada=NOW() WHERE usuario_id=? AND terminada IS NULL', [yo()['id']]);
    ir('repasar', ['s' => crear_sesion($ids)]);
}

function mi_sesion(): array { $s = fila('SELECT * FROM sesiones_repaso WHERE id=? AND usuario_id=?', [numero('s'), yo()['id']]) ?? no_existe(); $s['cola'] = json_decode($s['cola'], true); return $s; }

function ruta_repasar() {
    $s = mi_sesion(); $i = (int) $s['posicion'];
    if ($s['terminada'] || !isset($s['cola'][$i])) ir('repaso_fin', ['s' => $s['id']]);
    vista('repasar', ['titulo' => t('Repaso'), 's' => $s, 'i' => $i, 'item' => $s['cola'][$i], 'mod' => modalidades()[$s['cola'][$i]['m']]]);
}
function ruta_repaso_responder() {
    $s = mi_sesion(); $i = numero('i', -1);
    // Un doble envío o el botón «Atrás» no califica dos veces.
    if ($s['terminada'] || $i !== (int) $s['posicion'] || !isset($s['cola'][$i]) || isset($s['cola'][$i]['n'])) ir('repasar', ['s' => $s['id']]);
    $it = $s['cola'][$i];
    $notas = modalidades()[$it['m']]['calificar']($it['d'], ['r' => dato('r', 200), 'a' => is_array($_POST['a'] ?? null) ? $_POST['a'] : []]);
    en_transaccion(function () use (&$s, $i, $it, $notas) {
        // La fila se bloquea para que dos envíos simultáneos no cuenten doble.
        $ya = fila('SELECT posicion,cola FROM sesiones_repaso WHERE id=? FOR UPDATE', [$s['id']]);
        if (isset(json_decode($ya['cola'], true)[$i]['n'])) return;
        foreach ($notas as $p => $b) anotar_repaso((int) $s['id'], (int) $p, $it['m'], $b);
        $s['cola'][$i]['n'] = $notas; $s['cola'][$i]['r'] = dato('r', 200);
        // Lo que se falló vuelve una vez al final de la sesión como tarjeta.
        if (empty($it['d']['otra'])) foreach ($notas as $p => $b) if (!$b && ($w = fila('SELECT * FROM diccionario_personal WHERE id=?', [$p])))
            $s['cola'][] = ['m' => 'recordar', 'd' => modalidades()['recordar']['armar']($w) + ['otra' => 1]];
        consulta('UPDATE sesiones_repaso SET cola=?, segundos=LEAST(7200, segundos+?) WHERE id=?', [json_encode($s['cola'], JSON_UNESCAPED_UNICODE), max(0, min(300, numero('segundos'))), $s['id']]);
    });
    ir('repasar', ['s' => $s['id']]);
}
function ruta_repaso_seguir() {
    $s = mi_sesion(); $i = numero('i', -1);
    if (!$s['terminada'] && $i === (int) $s['posicion'] && isset($s['cola'][$i]['n']))
        consulta('UPDATE sesiones_repaso SET posicion=posicion+1, terminada=IF(posicion>=?,NOW(),NULL) WHERE id=? AND posicion=?', [count($s['cola']), $s['id'], $i]);
    ir('repasar', ['s' => $s['id']]);
}
function ruta_repaso_fin() {
    $s = mi_sesion(); if (!$s['terminada']) ir('repasar', ['s' => $s['id']]);
    vista('repaso_fin', ['titulo' => t('Repaso terminado'), 's' => $s,
        'r' => filas('SELECT r.termino, MIN(r.id) AS primero, (SELECT correcta FROM repasos x WHERE x.id=MIN(r.id)) AS bien, d.id, d.proximo, d.estado, d.significado FROM repasos r LEFT JOIN diccionario_personal d ON d.id=r.palabra_id WHERE r.sesion_id=? GROUP BY r.termino,d.id,d.proximo,d.estado,d.significado ORDER BY primero', [$s['id']]),
        'c' => contar_repaso((int) yo()['id'])]);
}
