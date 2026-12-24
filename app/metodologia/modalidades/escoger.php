<?php
// Reconocer el significado entre cuatro opciones.
return [
    'nombre' => 'Escoger el significado', 'ninos' => true, 'exigente' => false,
    'armar' => function (array $w) {
        $otros = columna("SELECT a.significado FROM acepciones a JOIN entradas n ON n.id=a.entrada_id WHERE n.activo=1 AND n.tipo=? AND n.termino<>? AND a.significado<>? AND " . mi_espacio('n')
            . (es_nino() ? " AND n.nivel='A1'" : '') . ' ORDER BY RAND() LIMIT 3', [$w['tipo'] ?? 'palabra', $w['termino'], $w['significado']]);
        if (count($otros) < 2) return null;
        $ops = array_values(array_unique([$w['significado'], ...$otros])); shuffle($ops);
        return ['p' => (int) $w['id'], 'termino' => $w['termino'], 'opciones' => $ops, 'solucion' => $w['significado']];
    },
    'mostrar' => function (array $d) {
        $h = '<p class="pista-en" lang="' . LENGUA . '">' . e($d['termino']) . ' ' . boton_voz($d['termino']) . '</p><p>' . te('¿Qué significa?') . '</p><div class="opciones">';
        foreach ($d['opciones'] as $i => $o) $h .= '<label class="opcion"><input type="radio" name="r" value="' . $i . '" required><span lang="es">' . e($o) . '</span></label>';
        return $h . '</div>';
    },
    'calificar' => fn(array $d, array $r) => [$d['p'] => ($d['opciones'][ctype_digit($r['r']) ? (int) $r['r'] : -1] ?? null) === $d['solucion']],
];
