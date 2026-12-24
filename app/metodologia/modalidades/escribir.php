<?php
// Recuperar la palabra a partir del significado.
return [
    'nombre' => 'Escribir la palabra', 'ninos' => false, 'exigente' => true,
    'armar' => fn(array $w) => ['p' => (int) $w['id'], 'es' => $w['significado'], 'solucion' => $w['termino'], 'clase' => $w['clase'] ?? ''],
    'mostrar' => fn(array $d) => '<p class="pista-es" lang="es">' . e($d['es']) . '</p><label for="r">' . te('Escríbalo en inglés') . '</label>'
        . '<input id="r" class="respuesta" name="r" lang="' . LENGUA . '" autocomplete="off" autocapitalize="none" spellcheck="false" maxlength="80" required autofocus><small>'
        . te('Empieza con «%s» y tiene %d palabras.', mb_substr($d['solucion'], 0, 1), count(explode(' ', $d['solucion']))) . '</small>',
    'calificar' => fn(array $d, array $r) => [$d['p'] => preg_replace('/^to /', '', normalizar($r['r'])) === normalizar($d['solucion'])],
];
