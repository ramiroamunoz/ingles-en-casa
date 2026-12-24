<?php
// Usuarios, acceso y permisos.

function yo(): ?array {
    static $u = false;
    if ($u === false) {
        $u = null;
        if (!empty($_SESSION['usuario_id'])) {
            $u = fila('SELECT u.*, e.nombre AS espacio FROM usuarios u JOIN espacios e ON e.id=u.espacio_id WHERE u.id=? AND u.activo=1', [$_SESSION['usuario_id']]);
            // El sello cambia con la clave: cierra las sesiones abiertas en otros equipos.
            if ($u && (int) $u['sello'] !== (int) ($_SESSION['sello'] ?? 0)) $u = null;
        }
    }
    return $u;
}
function es_nino(): bool { return (yo()['grupo'] ?? '') === 'ninos'; }

function puede(string $que): bool {
    $u = yo();
    if (!$u) return $que === 'publico';
    return match ($que) {
        'publico', 'sesion' => true,
        'configurar' => (bool) $u['puede_configurar'],
        'editor' => in_array($u['rol'], ['admin', 'editor'], true),
        'admin' => $u['rol'] === 'admin',
        default => false,
    };
}

/** Contenido común (espacio nulo) o del propio espacio. Se usa en todas las consultas de contenido. */
function mi_espacio(string $alias): string { return "($alias.espacio_id IS NULL OR $alias.espacio_id=" . (int) yo()['espacio_id'] . ')'; }
/** El contenido común solo lo modifica el espacio principal (el número 1). */
function puede_editar_contenido(array $c): bool {
    if (!empty($c['propietario_id'])) return (int) $c['propietario_id'] === (int) yo()['id']; // Un documento privado solo es de su dueño.
    if (!puede('editor')) return false;
    $mio = (int) yo()['espacio_id'];
    return $c['espacio_id'] === null ? $mio === 1 : (int) $c['espacio_id'] === $mio;
}

function crear_usuario(array $d): int {
    return en_transaccion(function () use ($d) {
        $id = insertar('usuarios', [
            'espacio_id' => $d['espacio_id'], 'nombre' => $d['nombre'], 'usuario' => $d['usuario'],
            'clave_hash' => password_hash($d['clave'], PASSWORD_DEFAULT), 'usa_pin' => $d['usa_pin'] ?? 0,
            'rol' => $d['rol'], 'grupo' => $d['grupo'], 'puede_configurar' => $d['puede_configurar'] ?? 1,
        ]);
        $p = insertar('perfiles', ['usuario_id' => $id, 'nombre' => 'Principal']);
        actualizar('usuarios', ['perfil_id' => $p], $id);
        if ($d['grupo'] === 'ninos')
            foreach (['preguntas' => 4, 'velocidad' => 'lenta', 'explicaciones' => 'momento'] as $k => $v)
                insertar('perfil_valores', ['perfil_id' => $p, 'clave' => $k, 'valor' => json_encode($v)]);
        return $id;
    });
}

/** Mensaje de error si la clave no sirve; vacío si es correcta. */
function revisar_clave(string $c, bool $pin): string {
    if ($pin) return preg_match('/^\d{4,8}$/', $c) ? '' : t('El PIN debe tener de 4 a 8 números.');
    return mb_strlen($c) >= 8 ? '' : t('La contraseña debe tener al menos 8 caracteres.');
}

function acceso_bloqueado(string $usuario, string $ip): bool {
    $n = fn($cond, $p, $min) => (int) valor("SELECT COUNT(*) FROM intentos_acceso WHERE $cond AND momento > NOW() - INTERVAL $min MINUTE", $p);
    if ($n('usuario=? AND ip=?', [$usuario, $ip], 15) >= 5) return true;
    if ($n('ip=?', [$ip], 15) >= 30) return true;
    // Un PIN es corto: se admite un máximo de fallos por día desde cualquier equipo.
    if (valor('SELECT usa_pin FROM usuarios WHERE usuario=?', [$usuario]) && $n('usuario=?', [$usuario], 1440) >= 20) return true;
    return false;
}

function entrar(string $usuario, string $clave): bool {
    $u = fila('SELECT * FROM usuarios WHERE usuario=? AND activo=1', [$usuario]);
    // Se calcula siempre un hash para no revelar si el usuario existe.
    $hash = $u['clave_hash'] ?? '$2y$10$b4jFZZ2Oc69Ydbgcu5DvIeMWhpgLW59z8Hl6tXL7stRgSUclXlQjm';
    if (!password_verify($clave, $hash) || !$u) {
        insertar('intentos_acceso', ['usuario' => $usuario, 'ip' => $_SERVER['REMOTE_ADDR'] ?? '']);
        return false;
    }
    consulta('DELETE FROM intentos_acceso WHERE usuario=? OR momento < NOW() - INTERVAL 7 DAY', [$usuario]);
    session_regenerate_id(true);
    $_SESSION = ['usuario_id' => $u['id'], 'sello' => $u['sello']];
    consulta('UPDATE usuarios SET ultimo_acceso=NOW() WHERE id=?', [$u['id']]);
    return true;
}
