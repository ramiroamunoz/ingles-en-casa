<?php
// Unir cuatro palabras con sus significados. Cada palabra se califica por separado.
return [
    'nombre' => 'Asociar palabras y significados', 'ninos' => true, 'exigente' => false,
    'armar' => function (array $ws) {
        $sig = array_column($ws, 'significado');
        if (count(array_unique($sig)) < count($ws)) return null;
        $mezcla = $sig; shuffle($mezcla);
        return ['pares' => array_map(fn($w) => ['p' => (int) $w['id'], 't' => $w['termino'], 's' => $w['significado']], $ws), 'opciones' => $mezcla];
    },
    'mostrar' => function (array $d) {
        $h = '<p>' . te('Una cada palabra con su significado.') . '</p><div class="pares">';
        foreach ($d['pares'] as $x) {
            $h .= '<div><label for="a' . $x['p'] . '" lang="' . LENGUA . '">' . e($x['t']) . '</label>' . boton_voz($x['t']) . '<select id="a' . $x['p'] . '" name="a[' . $x['p'] . ']" required><option value="">' . te('Elija') . '</option>';
            foreach ($d['opciones'] as $i => $o) $h .= '<option value="' . $i . '">' . e($o) . '</option>';
            $h .= '</select></div>';
        }
        return $h . '</div>';
    },
    'calificar' => function (array $d, array $r) {
        $n = [];
        foreach ($d['pares'] as $x) { $v = $r['a'][$x['p']] ?? ''; $n[$x['p']] = is_string($v) && ctype_digit($v) && ($d['opciones'][(int) $v] ?? null) === $x['s']; }
        return $n;
    },
];
