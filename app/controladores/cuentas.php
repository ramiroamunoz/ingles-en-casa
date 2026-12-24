<?php
function ruta_entrar() { if (yo()) ir('inicio'); vista('entrar', ['titulo' => t('Entrar'), 'usuario' => '', 'error' => '']); }

function ruta_entrar_ok() {
    $u = mb_strtolower(dato('usuario', 40)); $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $clave = is_string($_POST['clave'] ?? null) ? substr($_POST['clave'], 0, 200) : '';
    if (acceso_bloqueado($u, $ip)) $error = t('Hubo demasiados intentos. Espere 15 minutos o pida ayuda al administrador.');
    elseif (entrar($u, $clave)) ir('inicio');
    else $error = t('El usuario o la clave no coinciden.');
    vista('entrar', ['titulo' => t('Entrar'), 'usuario' => $u, 'error' => $error]);
}
function ruta_salir() {
    $_SESSION = []; session_regenerate_id(true); session_destroy();
    header('Location: ' . url('entrar'), true, 303); exit;
}

function ruta_cuenta() { vista('cuenta', ['titulo' => t('Mi cuenta')]); }
function ruta_cuenta_guardar() {
    $u = yo();
    actualizar('usuarios', ['idioma' => opcion('idioma', ['es', 'en'], 'es')], (int) $u['id']);
    $nueva = is_string($_POST['nueva'] ?? null) ? substr($_POST['nueva'], 0, 200) : '';
    if ($nueva !== '') {
        if (!password_verify(is_string($_POST['actual'] ?? null) ? $_POST['actual'] : '', $u['clave_hash'])) { aviso(t('La clave actual no es correcta.'), 'mal'); ir('cuenta'); }
        if ($m = revisar_clave($nueva, (bool) $u['usa_pin'])) { aviso($m, 'mal'); ir('cuenta'); }
        cambiar_clave((int) $u['id'], $nueva);
        session_regenerate_id(true);
        $_SESSION['sello'] = (int) $u['sello'] + 1;
    }
    aviso(t('Cambios guardados.')); ir('cuenta');
}
function cambiar_clave(int $id, string $c): void { consulta('UPDATE usuarios SET clave_hash=?, sello=sello+1 WHERE id=?', [password_hash($c, PASSWORD_DEFAULT), $id]); }

function ruta_usuarios() {
    vista('usuarios', ['titulo' => t('Personas'), 'lista' => filas('SELECT u.*, (SELECT COUNT(*) FROM lecturas l WHERE l.usuario_id=u.id AND l.terminada IS NOT NULL) AS leidas FROM usuarios u WHERE espacio_id=? ORDER BY activo DESC, nombre', [yo()['espacio_id']])]);
}
function usuario_de_mi_espacio(int $id): array {
    return fila('SELECT * FROM usuarios WHERE id=? AND espacio_id=?', [$id, yo()['espacio_id']]) ?? no_existe();
}
function ruta_usuario() {
    $id = numero('id');
    vista('usuario', ['titulo' => $id ? t('Editar persona') : t('Agregar persona'), 'u' => $id ? usuario_de_mi_espacio($id)
        : ['id' => 0, 'nombre' => '', 'usuario' => '', 'rol' => 'estudiante', 'grupo' => 'adultos', 'puede_configurar' => 1, 'usa_pin' => 0, 'activo' => 1]]);
}
function ruta_usuario_guardar() {
    $id = numero('id'); $u = $id ? usuario_de_mi_espacio($id) : null;
    $d = ['nombre' => dato('nombre', 60), 'usuario' => mb_strtolower(dato('usuario', 40)),
        'rol' => opcion('rol', ['admin', 'editor', 'estudiante'], 'estudiante'), 'grupo' => opcion('grupo', array_keys(GRUPOS), 'adultos'),
        'puede_configurar' => numero('puede_configurar') ? 1 : 0, 'usa_pin' => numero('usa_pin') ? 1 : 0];
    $clave = is_string($_POST['clave'] ?? null) ? substr($_POST['clave'], 0, 200) : '';
    $error = '';
    if ($d['nombre'] === '') $error = t('Escriba el nombre.');
    elseif (!preg_match('/^[a-z0-9._-]{3,40}$/', $d['usuario'])) $error = t('El usuario debe tener de 3 a 40 letras sin tilde, números, puntos o guiones.');
    elseif (valor('SELECT id FROM usuarios WHERE usuario=? AND id<>?', [$d['usuario'], $id])) $error = t('Ese nombre de usuario ya está ocupado.');
    elseif ($d['usa_pin'] && $d['rol'] !== 'estudiante') $error = t('Solo los estudiantes pueden entrar con PIN.');
    elseif (!$u || $clave !== '') $error = revisar_clave($clave, (bool) $d['usa_pin']);
    elseif ((bool) $u['usa_pin'] !== (bool) $d['usa_pin']) $error = t('Escriba la clave nueva: cambió la forma de entrar.');
    if (!$error && $u && $u['id'] == yo()['id'] && $d['rol'] !== 'admin') $error = t('No puede quitarse a sí mismo el rol de administrador.');
    if ($error) { aviso($error, 'mal'); vista('usuario', ['titulo' => $id ? t('Editar persona') : t('Agregar persona'), 'u' => $d + ['id' => $id, 'activo' => $u['activo'] ?? 1]]); return; }
    if (!$u) crear_usuario($d + ['espacio_id' => yo()['espacio_id'], 'clave' => $clave]);
    else {
        if ($u['id'] != yo()['id']) $d['activo'] = numero('activo') ? 1 : 0;
        actualizar('usuarios', $d, $id);
        if ($clave !== '') {
            cambiar_clave($id, $clave);
            consulta('DELETE FROM intentos_acceso WHERE usuario=?', [$d['usuario']]);
            if ($id == yo()['id']) $_SESSION['sello'] = (int) $u['sello'] + 1;
        }
    }
    aviso(t('Cambios guardados.')); ir('usuarios');
}
