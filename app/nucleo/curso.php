<?php
// Idioma que se enseña. El programa es uno solo; cada curso aporta su contenido (datos/) y sus reglas (app/cursos/xx.php).
// Para agregar otro idioma: copiar app/cursos/it.php, adaptarlo y crear su carpeta en datos/cursos/.

function cursos(): array { return ['en' => 'Inglés', 'it' => 'Italiano']; }

/** Dato del curso activo. curso('id', 'it') lo fija; solo lo usa el instalador. */
function curso(string $clave, ?string $fijar = null) {
    static $c = null;
    if ($fijar !== null) $c = require RAIZ . "/app/cursos/$fijar.php";
    if ($c === null) {
        $f = is_file(RAIZ . '/config.php') ? require RAIZ . '/config.php' : [];
        $id = $f['curso'] ?? 'en'; // Las instalaciones anteriores a la versión 5 son de inglés.
        $c = require RAIZ . '/app/cursos/' . (isset(cursos()[$id]) ? $id : 'en') . '.php';
    }
    return $c[$clave] ?? null;
}
function datos_curso(string $ruta): string { return RAIZ . '/datos/' . (curso('id') === 'en' ? '' : 'cursos/' . curso('id') . '/') . $ruta; }
/** Cada curso usa su propia sesión, por si dos instalaciones comparten dominio. */
function nombre_sesion(): string { return curso('id') === 'en' ? 'ingles' : 'curso_' . curso('id'); }
if (is_file(RAIZ . '/config.php')) define('LENGUA', curso('id'));
