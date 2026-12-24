<?php
// Verdadero o falso. datos: {"correcta":true}
return [
    'nombre' => 'Verdadero o falso',
    'mostrar' => fn(array $ej, string $campo) => '<div class="opciones dos">'
        . '<label class="opcion"><input type="radio" name="' . $campo . '" value="1" required><span lang="' . LENGUA . '">' . curso('vf')[0] . '</span></label>'
        . '<label class="opcion"><input type="radio" name="' . $campo . '" value="0"><span lang="' . LENGUA . '">' . curso('vf')[1] . '</span></label></div>',
    'acierta' => fn(array $d, string $r) => $r !== '' && ($r === '1') === (bool) $d['correcta'],
    'solucion' => fn(array $d) => curso('vf')[$d['correcta'] ? 0 : 1],
    'legible' => fn(array $d, string $r) => $r === '1' ? curso('vf')[0] : ($r === '0' ? curso('vf')[1] : ''),
    'desde_texto' => function (string $s) {
        $s = mb_strtolower(trim($s));
        if (in_array($s, ['true', 'verdadero', 'vero', 'v'], true)) return ['correcta' => true];
        if (in_array($s, ['false', 'falso', 'f'], true)) return ['correcta' => false];
        return null;
    },
    'a_texto' => fn(array $d) => $d['correcta'] ? 'true' : 'false',
    'ayuda' => 'Escriba true o false.',
];
