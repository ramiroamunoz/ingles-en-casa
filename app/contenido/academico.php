<?php
// Lectura académica: tipos de documento, disciplinas, diccionario académico y oraciones analizadas.

const DOCUMENTOS = ['articulo' => 'Artículo científico', 'revision' => 'Revisión bibliográfica', 'resumen' => 'Resumen científico (abstract)', 'marco' => 'Introducción o marco teórico',
    'metodologia' => 'Metodología', 'resultados' => 'Resultados', 'discusion' => 'Discusión', 'conclusion' => 'Conclusiones', 'capitulo' => 'Capítulo de libro',
    'ensayo' => 'Ensayo académico', 'informe' => 'Informe técnico', 'caso' => 'Estudio de caso', 'sistematica' => 'Revisión sistemática o metaanálisis'];
const ESCALONES = ['introductorio' => 'Introductorio', 'intermedio' => 'Intermedio', 'avanzado' => 'Artículo avanzado', 'especializado' => 'Literatura especializada'];
const DISCIPLINAS = ['Psicología', 'Sociología', 'Marketing', 'Administración de empresas', 'Economía', 'Comunicación', 'Educación', 'Ciencias sociales', 'Métodos de investigación', 'Estadística', 'Tecnología', 'Ciencias de la salud'];
const CATEGORIAS_ACAD = ['general' => 'Vocabulario académico', 'tecnico' => 'Vocabulario técnico', 'investigacion' => 'Vocabulario de investigación', 'expresion' => 'Expresiones científicas',
    'colocacion' => 'Collocations académicas', 'phrasal_formal' => 'Phrasal verbs formales', 'conector' => 'Conectores y transiciones', 'reporte' => 'Verbos para citar'];
const PAPELES = ['conector' => 'Conector', 'sujeto' => 'Sujeto', 'verbo' => 'Verbo', 'objeto' => 'Objeto', 'complemento' => 'Complemento', 'circunstancia' => 'Circunstancia', 'subordinada' => 'Cláusula subordinada', 'inciso' => 'Inciso'];

/** Textos que la persona puede ver: los comunes, los de su espacio y sus documentos privados. */
function mi_texto(string $a): string { return mi_espacio($a) . " AND ($a.propietario_id IS NULL OR $a.propietario_id=" . (int) yo()['id'] . ')'; }
function lista_disciplinas(bool $todas = false): array { return array_column(filas('SELECT id,nombre FROM disciplinas d WHERE ' . ($todas ? '' : 'activo=1 AND ') . mi_espacio('d') . ' ORDER BY nombre'), 'nombre', 'id'); }
function disciplina_id(string $nombre, ?int $espacio): ?int {
    $nombre = mb_substr(trim($nombre), 0, 80); if ($nombre === '') return null;
    return (int) valor('SELECT id FROM disciplinas WHERE nombre=? AND (espacio_id IS NULL OR espacio_id <=> ?) LIMIT 1', [$nombre, $espacio]) ?: insertar('disciplinas', ['nombre' => $nombre, 'espacio_id' => $espacio]);
}

/** Quita acentos tipográficos para comparar fragmentos con el texto. */
function plano(string $s): string { return trim(preg_replace('/\s+/u', ' ', strtr($s, ['’' => "'", '‘' => "'", '“' => '"', '”' => '"', '–' => '-', '—' => '-']))); }

/** Oraciones analizadas. Bloques separados por una línea en blanco:
 *  papel | fragmento | explicación     (con «- » delante, partes de la cláusula anterior)
 *  = traducción    ~ traducción literal incorrecta    > por qué falla y qué construcción es */
function interpretar_oraciones(string $s, string $cuerpo = ''): array {
    $r = []; $todo = mb_strtolower(plano($cuerpo));
    foreach (preg_split('/\n\s*\n/', trim(str_replace("\r", '', $s))) as $b) {
        if (trim($b) === '') continue;
        $o = ['partes' => [], 'traduccion' => '', 'literal' => '', 'explicacion' => '']; $or = []; $padre = '';
        foreach (explode("\n", trim($b)) as $l) {
            $l = trim($l); $m = $l[0] ?? '';
            if ($m === '=') $o['traduccion'] = trim(substr($l, 1));
            elseif ($m === '~') $o['literal'] = trim(substr($l, 1));
            elseif ($m === '>') $o['explicacion'] = trim(substr($l, 1));
            elseif ($l !== '') {
                $sub = str_starts_with($l, '- '); $c = array_pad(array_map('trim', explode('|', $sub ? substr($l, 2) : $l, 3)), 3, '');
                if (!isset(PAPELES[$c[0]]) || $c[1] === '') throw new RuntimeException(t('Oración analizada con un papel desconocido: %s', mb_substr($l, 0, 60)));
                if ($sub && !str_contains(mb_strtolower(plano($padre)), mb_strtolower(plano($c[1])))) throw new RuntimeException(t('Este fragmento no está en la cláusula anterior: %s', $c[1]));
                if (!$sub) { $or[] = $c[1]; $padre = $c[1]; }
                $o['partes'][] = [$c[0], $c[1], $c[2], $sub ? 1 : 0];
            }
        }
        if (!$or) throw new RuntimeException(t('Falta dividir la oración en partes.'));
        if ($todo !== '' && !str_contains($todo, mb_strtolower(plano(implode(' ', $or))))) throw new RuntimeException(t('Esta oración no aparece igual en el texto: %s', mb_substr(implode(' ', $or), 0, 70)));
        $o['partes'] = json_encode($o['partes'], JSON_UNESCAPED_UNICODE); $r[] = $o;
    }
    return $r;
}
function oraciones_de(int $texto): array { return array_map(fn($o) => ['partes' => json_decode($o['partes'], true)] + $o, filas('SELECT * FROM oraciones WHERE texto_id=? ORDER BY orden,id', [$texto])); }
function oraciones_a_texto(array $or): string {
    return implode("\n\n", array_map(fn($o) => implode("\n", array_map(fn($p) => rtrim(($p[3] ? '- ' : '') . "$p[0] | $p[1]" . ($p[2] !== '' ? " | $p[2]" : '')), $o['partes']))
        . ($o['traduccion'] !== '' ? "\n= " . $o['traduccion'] : '') . ($o['literal'] !== '' ? "\n~ " . $o['literal'] : '') . ($o['explicacion'] !== '' ? "\n> " . $o['explicacion'] : ''), $or));
}
function guardar_oraciones(int $texto, array $or): void {
    consulta('DELETE FROM oraciones WHERE texto_id=?', [$texto]);
    foreach ($or as $k => $o) insertar('oraciones', $o + ['texto_id' => $texto, 'orden' => $k]);
}

/** Enlaza con el texto las entradas que aparecen en él. $todo incluye el vocabulario general de B1 en adelante. */
function vincular_vocabulario(int $texto, bool $todo = false): int {
    $x = fila('SELECT cuerpo,espacio_id FROM textos WHERE id=?', [$texto]); $c = str_replace('’', "'", mb_strtolower($x['cuerpo'])); $n = 0;
    foreach (filas("SELECT id,termino,formas FROM entradas WHERE activo=1 AND (espacio_id IS NULL OR espacio_id <=> ?) AND (academica<>''" . ($todo ? " OR nivel IN ('B1','B2','C1','C2') OR tipo<>'palabra'" : '') . ')', [$x['espacio_id']]) as $e)
        foreach (formas($e) as $f)
            if (preg_match('~(?<![\p{L}' . (curso('elide') ? '' : "'") . '\-])' . preg_quote(str_replace('’', "'", $f), '~') . '(?![\p{L}])~u', $c)) { $n += consulta('INSERT IGNORE INTO texto_entradas VALUES (?,?)', [$texto, $e['id']])->rowCount(); break; }
    return $n;
}

/** Diccionario académico: categoría | término | ipa | clase | nivel | formas | significado | función | ejemplo = traducción | nota */
function importar_diccionario_academico(string $s, ?int $espacio): int {
    $n = 0;
    foreach (explode("\n", str_replace("\r", '', $s)) as $l) {
        if (trim($l) === '' || $l[0] === '#') continue;
        $c = array_pad(array_map('trim', explode('|', $l)), 10, '');
        if (!isset(CATEGORIAS_ACAD[$c[0]]) || $c[1] === '' || $c[6] === '') throw new RuntimeException("Entrada académica mal escrita: $l");
        $term = mb_strtolower($c[1]); $f = array_values(array_filter(array_map('trim', explode(',', $c[5]))));
        $ya = fila('SELECT * FROM entradas WHERE termino=? AND espacio_id <=> ? ORDER BY activo DESC,id LIMIT 1', [$term, $espacio]);
        if ($ya) {
            if (!$ya['activo']) continue; // Se borró a propósito.
            $f = array_values(array_unique([...(json_decode($ya['formas'], true) ?: []), ...$f]));
            actualizar('entradas', ['academica' => $ya['academica'] ?: $c[0], 'funcion' => $ya['funcion'] ?: $c[7], 'formas' => json_encode($f, JSON_UNESCAPED_UNICODE)], (int) $ya['id']); $n++; continue;
        }
        $id = insertar('entradas', ['espacio_id' => $espacio, 'termino' => $term, 'ipa' => $c[2], 'clase' => $c[3], 'nivel' => $c[4], 'academica' => $c[0], 'funcion' => $c[7], 'nota' => $c[9],
            'tipo' => ['phrasal verb' => 'phrasal', 'verbo con partícula' => 'phrasal', 'expresión' => 'expresion', 'colocación' => 'expresion', 'conector' => 'conector'][$c[3]] ?? 'palabra', 'formas' => json_encode($f, JSON_UNESCAPED_UNICODE)]);
        $a = insertar('acepciones', ['entrada_id' => $id, 'significado' => $c[6]]);
        [$en, $es] = array_pad(array_map('trim', explode(' = ', $c[8], 2)), 2, '');
        if ($en !== '') insertar('ejemplos', ['acepcion_id' => $a, 'ingles' => $en, 'espanol' => $es]);
        $n++;
    }
    return $n;
}

/** Divide un documento largo en partes sin cortar párrafos. Un subtítulo nunca queda al final de una parte. */
function partir(array $parrafos, int $max): array {
    $r = [[]]; $n = 0;
    foreach ($parrafos as $i => $p) {
        $w = contar_palabras($p);
        if ($n && $n + $w > $max * 1.25 || ($n >= $max * .8 && str_starts_with($p, '## '))) {
            $u = end($r); $k = array_key_last($u); $lleva = [];
            if ($k !== null && str_starts_with($u[$k], '## ')) { $lleva[$k] = $u[$k]; unset($r[count($r) - 1][$k]); }
            $r[] = $lleva; $n = 0;
        }
        $r[count($r) - 1][$i] = $p; $n += $w; // Se conserva el número de párrafo para emparejar la traducción.
    }
    return array_values(array_filter($r));
}

/** Arregla texto pegado: une líneas cortadas y palabras partidas con guion. Separa las referencias finales. */
function ordenar_texto(string $s): array {
    $s = str_replace(["\r\n", "\r", "\u{00AD}", "\u{00A0}"], ["\n", "\n", '', ' '], $s);
    $lin = array_filter(array_map('trim', explode("\n", $s)), fn($l) => $l !== '');
    $largas = count(array_filter($lin, fn($l) => mb_strlen($l) > 130));
    if (count($lin) > 6 && $largas < count($lin) * .3) { // Copiado de un PDF: cada renglón es una línea.
        $s = preg_replace('/(?<=\p{Ll})-\n(?=\p{Ll})/u', '', $s);
        $s = preg_replace('/(?<![.!?:”"\)])\n(?!\n|## )(?=\S)/u', ' ', $s);
        $s = preg_replace('/(?<!\n)\n(?=\p{Ll}|\d|\()/u', ' ', $s);
    }
    $s = preg_replace('/(?<!\n)\n(?!\n)/', "\n\n", $s);
    $p = parrafos(preg_replace('/[ \t]+/', ' ', $s)); $bib = '';
    foreach ($p as $k => $x) if ($k && preg_match('/^(?:## )?(?:\d+\.? )?(references|bibliography|works cited|literature cited|reference list|referencias|bibliografía|bibliografia|riferimenti bibliografici|riferimenti|opere citate)\.?:?$/iu', $x)) { $bib = implode("\n", array_slice($p, $k + 1)); $p = array_slice($p, 0, $k); break; }
    $p = array_map(fn($x) => preg_match('/^(?:\d+(?:\.\d+)*\.? )?(abstract|summary|introduction|background|literature review|theoretical framework|methods?|methodology|materials and methods|results|findings|discussion|results and discussion|limitations|conclusions?|riassunto|sommario|introduzione|premessa|quadro teorico|metodo|metodi|metodologia|materiali e metodi|risultati|discussione|risultati e discussione|limiti|conclusioni?)\.?:?$/iu', $x) ? '## ' . rtrim($x, '.: ') : $x, $p);
    return [implode("\n\n", $p), $bib];
}
