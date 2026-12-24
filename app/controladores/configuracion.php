<?php
/** Persona cuya configuración se edita: uno mismo o, si es administrador, alguien de su espacio. */
function persona(): array {
    $id = numero('persona') ?: (int) yo()['id'];
    if ($id === (int) yo()['id']) { if (!puede('configurar') && !puede('admin')) no_existe(); return yo(); }
    if (!puede('admin')) no_existe();
    return fila('SELECT * FROM usuarios WHERE id=? AND espacio_id=?', [$id, yo()['espacio_id']]) ?? no_existe();
}
/** La lectura académica se configura aparte: cambiar una sección no toca la otra. */
function opciones_de(bool $acad): array { return array_filter(opciones(), fn($k) => str_starts_with($k, 'acad_') === $acad, ARRAY_FILTER_USE_KEY); }
function ruta_configuracion() {
    $u = persona(); $acad = dato('seccion') === 'academico';
    if ($acad && $u['grupo'] === 'ninos') no_existe();
    vista('configuracion', ['titulo' => $acad ? t('Configuración de la lectura académica') : t('Configuración del aprendizaje'), 'acad' => $acad, 'ops' => opciones_de($acad), 'u' => $u, 'ajena' => $u['id'] != yo()['id'],
        'perfiles' => filas('SELECT * FROM perfiles WHERE usuario_id=? ORDER BY id', [$u['id']]), 'valores' => valores_perfil((int) $u['perfil_id']),
        'versiones' => filas('SELECT id,creado FROM perfil_versiones WHERE perfil_id=? ORDER BY id DESC LIMIT 30', [$u['perfil_id']])]);
}
function ruta_config_guardar() {
    $u = persona(); $n = []; $acad = dato('seccion') === 'academico';
    foreach (opciones_de($acad) as $k => $o) $n[$k] = limpiar_valor($o, $_POST['o'][$k] ?? null);
    guardar_perfil((int) $u['perfil_id'], $n);
    aviso(t('Configuración guardada.')); ir('configuracion', ($u['id'] != yo()['id'] ? ['persona' => $u['id']] : []) + ($acad ? ['seccion' => 'academico'] : []));
}
function ruta_perfil() {
    $u = persona(); $uid = (int) $u['id']; $acc = opcion('accion', ['usar', 'crear', 'renombrar', 'borrar', 'restaurar'], 'usar');
    $p = fila('SELECT * FROM perfiles WHERE id=? AND usuario_id=?', [numero('perfil') ?: $u['perfil_id'], $uid]) ?? no_existe();
    $nombre = dato('nombre', 80);
    if (in_array($acc, ['crear', 'renombrar'], true) && $nombre === '') aviso(t('Escriba el nombre del perfil.'), 'mal');
    elseif ($acc === 'usar') { actualizar('usuarios', ['perfil_id' => $p['id']], $uid); aviso(t('Ahora usa el perfil «%s».', $p['nombre'])); }
    elseif ($acc === 'crear') {
        $id = en_transaccion(function () use ($uid, $nombre, $p) {
            $id = insertar('perfiles', ['usuario_id' => $uid, 'nombre' => $nombre]);
            consulta('INSERT INTO perfil_valores (perfil_id,clave,valor) SELECT ?,clave,valor FROM perfil_valores WHERE perfil_id=?', [$id, $p['id']]);
            actualizar('usuarios', ['perfil_id' => $id], $uid);
            return $id;
        });
        aviso(t('Perfil creado como copia de «%s». Ya lo está usando.', $p['nombre']));
    }
    elseif ($acc === 'renombrar') { actualizar('perfiles', ['nombre' => $nombre], (int) $p['id']); aviso(t('Cambios guardados.')); }
    elseif ($acc === 'borrar') {
        if ($p['id'] == $u['perfil_id']) aviso(t('No se puede borrar el perfil en uso. Cambie primero a otro.'), 'mal');
        else { consulta('DELETE FROM perfiles WHERE id=?', [$p['id']]); aviso(t('Perfil borrado.')); }
    }
    elseif ($acc === 'restaurar') {
        $v = fila('SELECT valores FROM perfil_versiones WHERE id=? AND perfil_id=?', [numero('version'), $p['id']]) ?? no_existe();
        $n = []; $viejos = json_decode($v['valores'], true);
        foreach (opciones() as $k => $o) if (array_key_exists($k, $viejos)) $n[$k] = limpiar_valor($o, $viejos[$k]);
        guardar_perfil((int) $p['id'], $n); aviso(t('Configuración anterior recuperada.'));
    }
    ir('configuracion', $uid != yo()['id'] ? ['persona' => $uid] : []);
}
