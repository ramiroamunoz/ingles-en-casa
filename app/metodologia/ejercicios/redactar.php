<?php
// Escritura breve (resumir, parafrasear). Sin IA: comprueba la extensión, las ideas que deben aparecer y que no se copie el original.
// datos: {"min":8,"max":25,"ideas":[["order","sequence"]],"modelo":"...","fuente":"..."}. Sin fuente se compara con el texto de la lectura.
$revisar = function (array $d, string $r, array $ej = []): array {
    $pal = fn($s) => preg_split(curso('elide') ? '/[^\p{L}\p{N}]+/u' : '/[^\p{L}\p{N}\']+/u', mb_strtolower(str_replace('’', "'", $s)), -1, PREG_SPLIT_NO_EMPTY);
    $w = $pal($r); $n = curso('elide') ? contar_palabras($r) : count($w); $f = [];
    if ($n < $d['min']) $f[] = t('Tiene %d palabras; se pedían al menos %d.', $n, $d['min']);
    if ($n > $d['max']) $f[] = t('Tiene %d palabras; el máximo es %d.', $n, $d['max']);
    foreach ($d['ideas'] as $i) if (!array_filter($i, fn($x) => count($p = $pal($x)) && str_contains(' ' . implode(' ', $w) . ' ', ' ' . implode(' ', $p) . ' '))) $f[] = t('Falta una idea relacionada con «%s».', $i[0]);
    $fu = $d['fuente'] ?: (!empty($ej['texto_id']) ? (string) valor('SELECT cuerpo FROM textos WHERE id=?', [$ej['texto_id']]) : '');
    if ($fu !== '') { // Siete palabras seguidas iguales al original cuentan como copia.
        $o = ' ' . implode(' ', $pal($fu)) . ' ';
        for ($k = 0; $k + 7 <= count($w); $k++) if (str_contains($o, ' ' . ($s = implode(' ', array_slice($w, $k, 7))) . ' ')) { $f[] = t('Copió del original: «%s».', $s); break; }
    }
    return $f;
};
return [
    'nombre' => 'Escribir con sus palabras',
    'abierta' => true,
    'mostrar' => fn(array $ej, string $campo) => '<textarea class="respuesta larga" name="' . $campo . '" lang="' . LENGUA . '" rows="3" maxlength="1500" required aria-label="' . te('Su respuesta en inglés') . '"></textarea><small>' . te('Entre %d y %d palabras.', $ej['datos']['min'], $ej['datos']['max']) . '</small>',
    'acierta' => fn(array $d, string $r, array $ej = []) => !$revisar($d, $r, $ej),
    'detalle' => fn(array $d, string $r, array $ej = []) => implode(' ', $revisar($d, $r, $ej)),
    'solucion' => fn(array $d) => $d['modelo'],
    'legible' => fn(array $d, string $r) => $r,
    'desde_texto' => function (string $s) {
        $d = ['min' => 5, 'max' => 40, 'ideas' => [], 'modelo' => '', 'fuente' => ''];
        foreach (explode("\n", $s) as $l) {
            [$k, $v] = array_pad(array_map('trim', explode(':', $l, 2)), 2, '');
            if ($k === 'palabras' && preg_match('/^(\d+)\s*-\s*(\d+)$/', $v, $m)) { $d['min'] = (int) $m[1]; $d['max'] = (int) $m[2]; }
            elseif ($k === 'idea') { $i = array_values(array_filter(array_map('trim', explode(',', $v)), fn($x) => $x !== '')); if ($i) $d['ideas'][] = $i; }
            elseif (in_array($k, ['modelo', 'fuente'], true)) $d[$k] = $v;
            elseif ($l !== '') return null;
        }
        return $d['min'] > 0 && $d['max'] >= $d['min'] && $d['max'] <= 250 && ($d['modelo'] !== '' || $d['ideas'] || $d['fuente'] !== '') ? $d : null;
    },
    'a_texto' => fn(array $d) => "palabras: $d[min]-$d[max]" . implode('', array_map(fn($i) => "\nidea: " . implode(', ', $i), $d['ideas'])) . ($d['modelo'] !== '' ? "\nmodelo: " . una_linea($d['modelo']) : '') . ($d['fuente'] !== '' ? "\nfuente: " . una_linea($d['fuente']) : ''),
    'ayuda' => 'Una línea por dato. «palabras: 10-30», «idea: cause, causal» (basta una de las palabras), «modelo: respuesta de ejemplo» y «fuente: fragmento que no debe copiarse».',
];
