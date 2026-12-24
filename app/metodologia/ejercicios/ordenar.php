<?php
// Construir una oración con palabras desordenadas. datos: {"oracion":"...","mezcla":["..."]}
return [
    'nombre' => 'Ordenar oraciones',
    'mostrar' => function (array $ej, string $campo) {
        $h = '<div class="ordenar"><input class="respuesta" type="text" name="' . $campo . '" lang="' . LENGUA . '" autocomplete="off" maxlength="300" required aria-label="' . te('Su respuesta en inglés') . '"><div class="fichas" lang="' . LENGUA . '">';
        foreach ($ej['datos']['mezcla'] as $p) $h .= '<button type="button" class="ficha" data-ficha>' . e($p) . '</button>';
        return $h . '</div><button type="button" class="texto" data-vaciar>' . te('Empezar de nuevo') . '</button></div>';
    },
    'acierta' => fn(array $d, string $r) => normalizar($r) === normalizar($d['oracion']),
    'solucion' => fn(array $d) => $d['oracion'],
    'legible' => fn(array $d, string $r) => $r,
    'desde_texto' => function (string $s) {
        $s = trim(preg_replace('/\s+/', ' ', $s));
        $p = explode(' ', rtrim($s, '.!?'));
        if (count($p) < 3) return null;
        do { $m = $p; shuffle($m); } while ($m === $p && count(array_unique($p)) > 1);
        return ['oracion' => $s, 'mezcla' => $m];
    },
    'a_texto' => fn(array $d) => $d['oracion'],
    'ayuda' => 'Escriba la oración correcta; la aplicación desordena las palabras.',
];
