<?php
// Completar el espacio (___ en el enunciado). datos: {"validas":["gave up"]}
return [
    'nombre' => 'Completar espacios',
    'mostrar' => fn(array $ej, string $campo) => '<input class="respuesta" type="text" name="' . $campo . '" lang="' . LENGUA . '" autocomplete="off" autocapitalize="none" spellcheck="false" maxlength="80" required aria-label="' . te('Su respuesta en inglés') . '">',
    'acierta' => fn(array $d, string $r) => in_array(normalizar($r), array_map('normalizar', $d['validas']), true),
    'solucion' => fn(array $d) => $d['validas'][0],
    'legible' => fn(array $d, string $r) => $r,
    'desde_texto' => function (string $s) {
        $v = array_values(array_filter(array_map('trim', preg_split('/[\n\/]/', $s)), fn($x) => $x !== ''));
        return $v ? ['validas' => $v] : null;
    },
    'a_texto' => fn(array $d) => implode("\n", $d['validas']),
    'ayuda' => 'Una respuesta aceptada por línea. En la pregunta, marque el espacio con ___.',
];
