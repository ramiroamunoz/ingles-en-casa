<?php
function ruta_diccionario() {
    $f = ['estado' => opcion('estado', array_keys(ESTADOS), ''), 'q' => dato('q', 60), 'coleccion' => numero('coleccion')];
    $w = ['d.usuario_id=?']; $p = [yo()['id']];
    if ($f['estado']) { $w[] = 'd.estado=?'; $p[] = $f['estado']; }
    if ($f['q'] !== '') { $w[] = '(d.termino LIKE ? OR d.significado LIKE ?)'; $b = '%' . addcslashes($f['q'], '%_\\') . '%'; array_push($p, $b, $b); }
    if ($f['coleccion']) { $w[] = 'EXISTS (SELECT 1 FROM coleccion_palabras c JOIN colecciones k ON k.id=c.coleccion_id WHERE c.palabra_id=d.id AND k.id=? AND k.usuario_id=d.usuario_id)'; $p[] = $f['coleccion']; }
    vista('diccionario', ['titulo' => t('Diccionario personal'), 'f' => $f,
        'colecciones' => array_column(filas('SELECT id,nombre FROM colecciones WHERE usuario_id=? ORDER BY nombre', [yo()['id']]), 'nombre', 'id'),
        'lista' => filas('SELECT d.*, n.ipa, n.clase FROM diccionario_personal d LEFT JOIN entradas n ON n.id=d.entrada_id WHERE ' . implode(' AND ', $w) . ' ORDER BY d.termino LIMIT 1000', $p)]);
}
function ruta_palabra_guardar() {
    $e = numero('e') ? entrada_visible(numero('e')) : null;
    $tx = numero('t') ? texto_visible(numero('t')) : null;
    $term = $e ? $e['termino'] : mb_strtolower(dato('termino', 80)); $sig = $e ? ($e['acepciones'][0]['significado'] ?? '') : dato('significado', 255);
    $json = ($_SERVER['HTTP_X_FICHA'] ?? '') !== '';
    if ($term === '' || $sig === '') { if ($json) error_web(422, t('Escriba la palabra y su significado.')); aviso(t('Escriba la palabra y su significado.'), 'mal'); ir('diccionario'); }
    if (!$e && ($b = buscar_entrada($term)) && $b['termino'] === $term) $e = $b;
    guardar_en_diccionario($term, $sig, $e ? (int) $e['id'] : null, $tx ? (int) $tx['id'] : null);
    if ($json) json_salida(['mio' => fila('SELECT id,estado,significado FROM diccionario_personal WHERE usuario_id=? AND termino=?', [yo()['id'], $term])]);
    aviso(t('Palabra guardada.'));
    if ($e && dato('volver') === 'ficha') ir('ficha', ['id' => $e['id']]);
    ir('diccionario');
}
function mi_palabra_o_nada(): array { return fila('SELECT * FROM diccionario_personal WHERE id=? AND usuario_id=?', [numero('id'), yo()['id']]) ?? no_existe(); }
function ruta_palabra_estado() {
    $d = mi_palabra_o_nada(); $e = opcion('estado', array_keys(ESTADOS), $d['estado']);
    cambiar_estado($d, $e);
    json_salida(['estado' => $e]);
}
function ruta_palabra_quitar() { $d = mi_palabra_o_nada(); consulta('DELETE FROM diccionario_personal WHERE id=?', [$d['id']]); aviso(t('Se quitó «%s» del diccionario.', $d['termino'])); ir('diccionario'); }

function ruta_mi_palabra() {
    $d = mi_palabra_o_nada();
    vista('mi_palabra', ['titulo' => $d['termino'], 'd' => $d, 'n' => $d['entrada_id'] ? entrada_visible((int) $d['entrada_id']) : null,
        'colecciones' => filas('SELECT k.id,k.nombre,EXISTS(SELECT 1 FROM coleccion_palabras c WHERE c.coleccion_id=k.id AND c.palabra_id=?) AS puesta FROM colecciones k WHERE k.usuario_id=? ORDER BY k.nombre', [$d['id'], yo()['id']])]);
}
function ruta_mi_palabra_guardar() {
    $d = mi_palabra_o_nada(); $sig = dato('significado', 255);
    if ($sig === '') { aviso(t('Escriba la palabra y su significado.'), 'mal'); ir('mi_palabra', ['id' => $d['id']]); }
    actualizar('diccionario_personal', ['significado' => $sig, 'nota' => dato('nota', 400)], (int) $d['id']);
    cambiar_estado($d, opcion('estado', array_keys(ESTADOS), $d['estado']));
    $marcadas = is_array($_POST['colecciones'] ?? null) ? array_filter($_POST['colecciones'], 'is_scalar') : [];
    $mias = columna('SELECT id FROM colecciones WHERE usuario_id=?', [yo()['id']]);
    if (($nueva = dato('coleccion_nueva', 80)) !== '') {
        consulta('INSERT IGNORE INTO colecciones (usuario_id,nombre) VALUES (?,?)', [yo()['id'], $nueva]);
        $id = valor('SELECT id FROM colecciones WHERE usuario_id=? AND nombre=?', [yo()['id'], $nueva]); $mias[] = $id; $marcadas[] = $id;
    }
    consulta('DELETE FROM coleccion_palabras WHERE palabra_id=?', [$d['id']]);
    foreach (array_unique($mias) as $k) if (in_array($k, $marcadas)) consulta('INSERT INTO coleccion_palabras VALUES (?,?)', [$k, $d['id']]);
    aviso(t('Cambios guardados.')); ir('mi_palabra', ['id' => $d['id']]);
}
/** Borra una colección; las palabras permanecen en el diccionario. */
function ruta_coleccion() {
    consulta('DELETE FROM colecciones WHERE id=? AND usuario_id=?', [numero('id'), yo()['id']]);
    aviso(t('Se borró la colección. Las palabras siguen en su diccionario.')); ir('diccionario');
}

/** Cambiar el estado a mano también ordena el calendario de repaso. */
function cambiar_estado(array $d, string $e): void {
    if ($e === $d['estado']) return;
    $c = ['estado' => $e, 'proximo' => null, 'aprendida' => $e === 'conocida' ? date('Y-m-d H:i:s') : null];
    if ($e === 'nueva') $c += ['paso' => 0, 'repasada' => null];
    elseif ($e === 'aprendiendo' && $d['estado'] === 'conocida') $c['paso'] = 0;
    actualizar('diccionario_personal', $c, (int) $d['id']);
}
