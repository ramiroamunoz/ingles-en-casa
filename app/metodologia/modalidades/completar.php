<?php
// Completar un ejemplo real de la ficha.
return [
    'nombre' => 'Completar un ejemplo', 'ninos' => false, 'exigente' => true,
    'armar' => function (array $w) {
        if (empty($w['entrada_id']) || empty($w['formas'])) return null;
        $f = formas($w); usort($f, fn($a, $b) => mb_strlen($b) <=> mb_strlen($a));
        $re = '~(?<!\pL)(' . implode('|', array_map(fn($x) => str_replace("'", "['’]", preg_quote($x, '~')), $f)) . ')(?!\pL)~iu';
        foreach (filas('SELECT j.ingles,j.espanol FROM ejemplos j JOIN acepciones a ON a.id=j.acepcion_id WHERE a.entrada_id=? ORDER BY RAND()', [$w['entrada_id']]) as $j)
            if (preg_match($re, $j['ingles'], $m))
                return ['p' => (int) $w['id'], 'frase' => preg_replace($re, '___', $j['ingles'], 1), 'es' => $j['espanol'], 'solucion' => $m[1], 'termino' => $w['termino']];
        return null;
    },
    'mostrar' => fn(array $d) => '<p class="pista-en" lang="' . LENGUA . '">' . e($d['frase']) . '</p><p class="es" lang="es">' . e($d['es']) . '</p>'
        . '<label for="r">' . te('Escriba lo que falta (%d palabras)', count(explode(' ', $d['solucion']))) . '</label><input id="r" class="respuesta" name="r" lang="' . LENGUA . '" autocomplete="off" autocapitalize="none" spellcheck="false" maxlength="80" required autofocus>',
    'calificar' => fn(array $d, array $r) => [$d['p'] => normalizar($r['r']) === normalizar($d['solucion'])],
];
