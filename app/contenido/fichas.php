<?php
// Fichas de phrasal verbs y expresiones: uso, estructura, acepciones y errores frecuentes.

const USOS = ['S' => 'Separable', 'I' => 'Inseparable', 'N' => 'Sin objeto'];
const USOS_AYUDA = [
    'S' => 'El objeto puede ir al final o en medio. Un pronombre (it, them, him) va siempre en medio.',
    'I' => 'Las partes no se separan. El objeto y los pronombres van al final.',
    'N' => 'No lleva objeto directo: la acción recae en el propio sujeto.',
];

/** Formato de datos/fichas: la primera línea es término | ipa | nivel | formas | uso | estructura; «-» conserva lo que ya existe. */
function importar_fichas(string $s, string $tipo): void {
    foreach (preg_split('/\n\s*\n/', trim(str_replace("\r", '', $s))) as $b) {
        $l = explode("\n", $b);
        $c = array_map(fn($x) => trim($x) === '-' ? '' : trim($x), explode('|', array_shift($l)));
        $term = mb_strtolower($c[0]);
        $n = fila('SELECT * FROM entradas WHERE termino=? AND espacio_id IS NULL ORDER BY activo DESC, id LIMIT 1', [$term]);
        $es_uso = in_array($c[4], ['S', 'I', 'N'], true);
        if (!$n) {
            if ($c[1] === '') continue; // Se borró del vocabulario: no se vuelve a crear.
            $con = $c[4] === 'conector';
            $id = insertar('entradas', ['termino' => $term, 'ipa' => $c[1], 'nivel' => $c[2], 'tipo' => $con ? 'conector' : $tipo,
                'clase' => $tipo === 'phrasal' ? 'phrasal verb' : ($con ? 'conector' : 'expresión'),
                'formas' => json_encode(array_values(array_filter(array_map('trim', explode(',', $c[3])))), JSON_UNESCAPED_UNICODE), 'nota' => '']);
        } else $id = (int) $n['id'];
        actualizar('entradas', ['uso' => $es_uso ? $c[4] : '', 'estructura' => $c[5]], $id);
        $orden = 1 + (int) valor('SELECT COALESCE(MAX(orden),-1) FROM acepciones WHERE entrada_id=?', [$id]);
        foreach ($l as $x) {
            $marca = $x[0]; $x = trim(substr($x, 1));
            if ($marca === '=') {
                [$sig, $ctx, $ejs] = array_map('trim', explode('|', $x));
                if (valor('SELECT id FROM acepciones WHERE entrada_id=? AND significado=?', [$id, $sig])) continue;
                $a = insertar('acepciones', ['entrada_id' => $id, 'significado' => $sig, 'contexto' => mb_strtoupper(mb_substr($ctx, 0, 1)) . mb_substr($ctx, 1), 'orden' => $orden++]);
                foreach (explode(' ;; ', $ejs) as $j) { [$en, $es] = explode(' = ', $j, 2); insertar('ejemplos', ['acepcion_id' => $a, 'ingles' => trim($en), 'espanol' => trim($es)]); }
            } elseif ($marca === '~') { if (!$n) actualizar('entradas', ['nota' => $x], $id); }
            elseif ($marca === 'x') {
                [$fr, $exp] = array_map('trim', explode('|', $x)); [$mal, $bien] = array_map('trim', explode(' => ', $fr));
                if (!valor('SELECT id FROM correcciones WHERE entrada_id=? AND incorrecta=?', [$id, $mal]))
                    insertar('correcciones', ['entrada_id' => $id, 'incorrecta' => $mal, 'correcta' => $bien, 'explicacion' => $exp]);
            }
        }
    }
}
