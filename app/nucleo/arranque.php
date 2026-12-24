<?php
// Preparación común: errores, sesión, cabeceras de seguridad y archivos de la aplicación.
const VERSION = '5.0.0';
date_default_timezone_set('America/La_Paz');
mb_internal_encoding('UTF-8');
ini_set('display_errors', '0');
error_reporting(E_ALL);
ini_set('log_errors', '1');
ini_set('error_log', RAIZ . '/datos/registro.log');

require RAIZ . '/app/nucleo/bd.php';
require RAIZ . '/app/nucleo/ayudas.php';
require RAIZ . '/app/nucleo/curso.php';
require RAIZ . '/app/cuentas/cuentas.php';
require RAIZ . '/app/configuracion/configuracion.php';
require RAIZ . '/app/metodologia/evaluacion.php';
require RAIZ . '/app/contenido/contenido.php';
require RAIZ . '/app/contenido/fichas.php';
require RAIZ . '/app/contenido/academico.php';
require RAIZ . '/app/metodologia/academico.php';
require RAIZ . '/app/metodologia/repaso.php';
require RAIZ . '/app/metodologia/practica.php';
require RAIZ . '/app/metodologia/sesion.php';
require RAIZ . '/app/contenido/intercambio.php';
require RAIZ . '/app/nucleo/copias.php';
require RAIZ . '/vistas/_dibujos.php';
require RAIZ . '/vistas/_portadas.php';
require RAIZ . '/app/nucleo/actualizacion.php';

$seguro = (($_SERVER['HTTPS'] ?? '') !== '' && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['SERVER_PORT'] ?? '') === '443';
ini_set('session.save_path', RAIZ . '/datos/sesiones');
ini_set('session.gc_maxlifetime', (string) (30 * 86400));
ini_set('session.gc_probability', '1');
ini_set('session.gc_divisor', '200');
ini_set('session.use_strict_mode', '1');
session_name(nombre_sesion());
session_set_cookie_params(['lifetime' => 30 * 86400, 'path' => '/', 'secure' => $seguro, 'httponly' => true, 'samesite' => 'Lax']);
session_start();

header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; object-src 'none'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'");
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store');
if ($seguro) header('Strict-Transport-Security: max-age=15552000');

set_exception_handler(function (Throwable $e) {
    error_log($e::class . ': ' . $e->getMessage() . ' en ' . $e->getFile() . ':' . $e->getLine());
    while (ob_get_level()) ob_end_clean();
    if (($_SERVER['HTTP_X_FICHA'] ?? '') !== '') json_salida(['error' => 'Ocurrió un error. Intente de nuevo.'], 500);
    http_response_code(500);
    echo '<!doctype html><meta charset="utf-8"><title>Error</title><p style="font:18px sans-serif;margin:3em">Ocurrió un error y quedó anotado en datos/registro.log. <a href="index.php">Volver al inicio</a></p>';
});

if (empty($sin_usuario)) actualizar_si_hace_falta();
if (empty($sin_usuario)) $GLOBALS['idioma'] = yo()['idioma'] ?? 'es';
