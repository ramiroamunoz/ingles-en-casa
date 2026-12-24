<?php
// Asistente de instalación. Se desactiva solo cuando existe config.php.
define('RAIZ', __DIR__);
$sin_usuario = true;
if (is_file(RAIZ . '/config.php')) { header('Location: index.php'); exit; }
$faltan = [];
if (PHP_VERSION_ID < 80100) $faltan[] = 'PHP 8.1 o superior. Este sitio usa ' . PHP_VERSION . '; cámbielo en «MultiPHP Manager» de cPanel.';
foreach (['pdo_mysql', 'mbstring', 'json'] as $x) if (!extension_loaded($x)) $faltan[] = "la extensión $x de PHP. Actívela en «Select PHP Version», pestaña Extensions.";
foreach (['.' => RAIZ, 'datos' => RAIZ . '/datos', 'datos/sesiones' => RAIZ . '/datos/sesiones'] as $n => $d) if (!is_writable($d)) $faltan[] = "permiso de escritura en la carpeta «$n». En el Administrador de archivos, use Permisos y escriba 755.";
if (!$faltan) require RAIZ . '/app/nucleo/arranque.php';
$v = ['servidor' => 'localhost', 'base' => '', 'usuario_bd' => '', 'clave_bd' => '', 'curso' => 'en', 'espacio' => '', 'nombre' => '', 'usuario' => '', 'clave' => ''];
$error = '';
if (!$faltan && $_SERVER['REQUEST_METHOD'] === 'POST') {
    exigir_ficha();
    foreach ($v as $k => $_) $v[$k] = is_string($_POST[$k] ?? null) ? ($k === 'clave' || $k === 'clave_bd' ? substr($_POST[$k], 0, 200) : dato($k, 80)) : '';
    $v['usuario'] = mb_strtolower($v['usuario']); if (!isset(cursos()[$v['curso']])) $v['curso'] = 'en'; curso('id', $v['curso']);
    if ($v['espacio'] === '') $v['espacio'] = curso('espacio');
    if ($v['nombre'] === '') $error = 'Escriba su nombre.';
    elseif (!preg_match('/^[a-z0-9._-]{3,40}$/', $v['usuario'])) $error = 'El usuario debe tener de 3 a 40 letras sin tilde, números, puntos o guiones.';
    elseif (mb_strlen($v['clave']) < 8) $error = 'La contraseña debe tener al menos 8 caracteres.';
    elseif (!preg_match('/^[\w.:\-]+$/', $v['servidor']) || !preg_match('/^[\w\-]+$/', $v['base'])) $error = 'Revise el servidor y el nombre de la base de datos.';
    else {
        try { bd(conectar($v['servidor'], $v['base'], $v['usuario_bd'], $v['clave_bd'])); }
        catch (PDOException $e) {
            error_log($e->getMessage());
            $error = 'No se pudo conectar a la base de datos. Revise el nombre, el usuario y la contraseña, y que el usuario esté agregado a la base con todos los privilegios.';
        }
        if (!$error && filas('SHOW TABLES')) $error = 'Esa base de datos ya tiene tablas. Use una base nueva y vacía para no mezclar aplicaciones.';
        if (!$error) {
            set_time_limit(120);
            try {
                ejecutar_sql(RAIZ . '/datos/sql/001.sql');
                for ($i = 2; $i <= ESQUEMA; $i++) ejecutar_sql(RAIZ . sprintf('/datos/sql/%03d.sql', $i));
                sincronizar_catalogo();
                instalar_lecturas();
                instalar_fichas();
                instalar_practicas();
                instalar_academico();
                completar_version_2();
                en_transaccion(function () use ($v) {
                    $e = insertar('espacios', ['nombre' => $v['espacio']]);
                    importar_diagnostico();
                    $GLOBALS['espacio_nuevo'] = $e;
                });
                crear_usuario(['espacio_id' => $GLOBALS['espacio_nuevo'], 'nombre' => $v['nombre'], 'usuario' => $v['usuario'], 'clave' => $v['clave'], 'rol' => 'admin', 'grupo' => 'adultos']);
                consulta("REPLACE INTO ajustes (clave,valor) VALUES ('version',?)", [marca_actual()]);
                $c = ['curso' => $v['curso'], 'servidor' => $v['servidor'], 'base' => $v['base'], 'usuario' => $v['usuario_bd'], 'clave' => $v['clave_bd']];
                if (file_put_contents(RAIZ . '/config.php', "<?php\n// Datos de conexión. No comparta este archivo ni lo suba a GitHub.\nreturn " . var_export($c, true) . ";\n") === false) throw new RuntimeException('No se pudo escribir config.php');
                @chmod(RAIZ . '/config.php', 0640);
                if (session_name() !== nombre_sesion()) { session_destroy(); session_name(nombre_sesion()); session_id(session_create_id()); ini_set('session.use_strict_mode', '0'); session_start(); }
                entrar($v['usuario'], $v['clave']);
                aviso('La aplicación quedó instalada.');
                header('Location: index.php'); exit;
            } catch (Throwable $e) {
                error_log($e::class . ': ' . $e->getMessage());
                // La base estaba vacía: se dejan sin efecto las tablas creadas para poder repetir la instalación.
                bd()->exec('SET FOREIGN_KEY_CHECKS=0');
                foreach (columna('SHOW TABLES') as $t) bd()->exec('DROP TABLE `' . str_replace('`', '', $t) . '`');
                $error = 'La instalación no terminó y se deshizo lo avanzado. El detalle está en datos/registro.log.';
            }
        }
    }
}
$h = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
?><!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex"><title>Instalar la aplicación de idiomas</title><link rel="stylesheet" href="recursos/estilo.css"></head>
<body><main><h1>Instalar la aplicación de idiomas</h1>
<?php if ($faltan): ?><p>Antes de instalar falta:</p><ul><?php foreach ($faltan as $f) echo '<li>' . $h($f) . '</li>' ?></ul><p><a class="boton" href="instalar.php">Comprobar otra vez</a></p>
<?php else: ?><?php if ($error): ?><p class="aviso mal" role="alert"><?= $h($error) ?></p><?php endif ?>
<form class="ficha-form" method="post"><?= campo_ficha() ?>
<h2>Curso</h2><label for="curso">Idioma que se va a aprender</label><select id="curso" name="curso"><?php foreach (cursos() as $k => $n): ?><option value="<?= $k ?>"<?= $v['curso'] === $k ? ' selected' : '' ?>><?= $h($n) ?></option><?php endforeach ?></select>
<h2>Base de datos</h2><p>Son los datos que creó en cPanel, en «Bases de datos MySQL».</p>
<label for="base">Nombre de la base</label><input id="base" name="base" value="<?= $h($v['base']) ?>" autocapitalize="none" spellcheck="false" required><small>Completo, con el prefijo de su cuenta. Ejemplo: cuenta_idiomas. Cada idioma necesita su propia base.</small>
<label for="usuario_bd">Usuario de la base</label><input id="usuario_bd" name="usuario_bd" value="<?= $h($v['usuario_bd']) ?>" autocapitalize="none" spellcheck="false" required>
<label for="clave_bd">Contraseña de la base</label><input type="password" id="clave_bd" name="clave_bd" autocomplete="off">
<label for="servidor">Servidor</label><input id="servidor" name="servidor" value="<?= $h($v['servidor']) ?>" required><small>En HostGator es localhost.</small>
<h2>Su cuenta de administrador</h2>
<label for="espacio">Nombre de la aplicación</label><input id="espacio" name="espacio" value="<?= $h($v['espacio']) ?>" maxlength="80" placeholder="Inglés en casa, Italiano en casa..."><small>Si lo deja vacío, se usa «Inglés en casa» o «Italiano en casa».</small>
<label for="nombre">Su nombre</label><input id="nombre" name="nombre" value="<?= $h($v['nombre']) ?>" maxlength="60" required>
<label for="usuario">Usuario para entrar</label><input id="usuario" name="usuario" value="<?= $h($v['usuario']) ?>" maxlength="40" autocapitalize="none" spellcheck="false" autocomplete="username" required>
<label for="clave">Contraseña</label><input type="password" id="clave" name="clave" minlength="8" autocomplete="new-password" required><small>Al menos 8 caracteres.</small>
<button class="principal">Instalar</button></form><?php endif ?></main></body></html>
