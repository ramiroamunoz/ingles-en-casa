<?php
// Tarjeta de memoria: se piensa la respuesta, se descubre y cada quien dice si la recordó.
return [
    'nombre' => 'Tarjetas de memoria', 'ninos' => true, 'exigente' => false,
    'armar' => fn(array $w) => ['p' => (int) $w['id'], 'termino' => $w['termino'], 'solucion' => $w['significado']],
    'mostrar' => fn(array $d) => '<p>' . te('¿Cómo se dice en inglés? Piénselo antes de ver la respuesta.') . '</p><p class="pista-es" lang="es">' . e($d['solucion']) . '</p>'
        . '<details class="tarjeta"><summary>' . te('Ver la respuesta') . '</summary><p class="pista-en" lang="' . LENGUA . '">' . e($d['termino']) . ' ' . boton_voz($d['termino']) . '</p>'
        . '<p class="acciones"><button class="principal" name="r" value="1">' . te('La recordé') . '</button> <button name="r" value="0">' . te('No la recordé') . '</button></p></details>',
    'calificar' => fn(array $d, array $r) => [$d['p'] => $r['r'] === '1'],
    'propio_boton' => true,
];
