<?php
// Selección múltiple. datos: {"opciones":[{"t":"texto","img":"gato"}],"correcta":0}
return [
    'nombre' => 'Selección múltiple',
    'mostrar' => function (array $ej, string $campo) {
        $h = '<div class="opciones">';
        foreach ($ej['datos']['opciones'] as $i => $o) {
            $img = !empty($o['img']) ? dibujo($o['img']) : '';
            $h .= '<label class="opcion' . ($img ? ' con-dibujo' : '') . '"><input type="radio" name="' . $campo . '" value="' . $i . '" required>'
                . $img . '<span lang="' . LENGUA . '">' . e($o['t']) . '</span></label>';
        }
        return $h . '</div>';
    },
    'acierta' => fn(array $d, string $r) => $r !== '' && ctype_digit($r) && (int) $r === (int) $d['correcta'],
    'solucion' => fn(array $d) => $d['opciones'][$d['correcta']]['t'],
    'legible' => fn(array $d, string $r) => ctype_digit($r) ? ($d['opciones'][(int) $r]['t'] ?? '') : '',
    // Del editor: respuesta correcta en la primera línea; las demás son incorrectas.
    'desde_texto' => function (string $s) {
        $l = array_values(array_filter(array_map('trim', explode("\n", $s)), fn($x) => $x !== ''));
        if (count($l) < 2) return null;
        $ops = array_map(function ($x) {
            [$t, $img] = array_pad(array_map('trim', explode('@', $x, 2)), 2, '');
            return $img === '' ? ['t' => $t] : ['t' => $t, 'img' => $img];
        }, array_slice($l, 0, 6));
        $buena = $ops[0]['t'];
        shuffle($ops);
        return ['opciones' => $ops, 'correcta' => array_search($buena, array_column($ops, 't'), true)];
    },
    'a_texto' => function (array $d) {
        $f = fn($o) => $o['t'] . (empty($o['img']) ? '' : ' @' . $o['img']);
        $l = [$f($d['opciones'][$d['correcta']])];
        foreach ($d['opciones'] as $i => $o) if ($i !== (int) $d['correcta']) $l[] = $f($o);
        return implode("\n", $l);
    },
    'ayuda' => 'Una respuesta por línea. La primera es la correcta; la aplicación las mezcla al guardar.',
];
