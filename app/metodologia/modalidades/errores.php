<?php
// Decidir si una oración es correcta. Los errores son los habituales de quienes hablan español.
return [
    'nombre' => 'Detectar errores', 'ninos' => false, 'exigente' => true,
    'armar' => function (array $w) {
        if (empty($w['entrada_id'])) return null;
        $c = fila('SELECT * FROM correcciones WHERE entrada_id=? ORDER BY RAND() LIMIT 1', [$w['entrada_id']]);
        if (!$c) return null;
        $buena = (bool) random_int(0, 1);
        return ['p' => (int) $w['id'], 'frase' => $c[$buena ? 'correcta' : 'incorrecta'], 'buena' => $buena, 'solucion' => $c['correcta'], 'explicacion' => $c['explicacion'], 'termino' => $w['termino']];
    },
    'mostrar' => fn(array $d) => '<p class="pista-en" lang="' . LENGUA . '">' . e($d['frase']) . '</p><p>' . te('¿Esta oración es correcta?') . '</p><div class="opciones dos">'
        . '<label class="opcion"><input type="radio" name="r" value="1" required><span>' . te('Sí') . '</span></label><label class="opcion"><input type="radio" name="r" value="0"><span>' . te('No') . '</span></label></div>',
    'calificar' => fn(array $d, array $r) => [$d['p'] => in_array($r['r'], ['0', '1'], true) && ($r['r'] === '1') === $d['buena']],
];
