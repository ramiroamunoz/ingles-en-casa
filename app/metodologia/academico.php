<?php
// Reconocimiento de rasgos del lenguaje académico por reglas (sin IA) y ejercicios creados a partir de un documento.
// Las reglas señalan lo que casi siempre es correcto; no hacen un análisis sintáctico completo.

const MARCAS = ['logica' => ['Conectores', 'Unen ideas y anuncian qué relación tienen: contraste, causa, consecuencia, ejemplo.'],
    'cautela' => ['Cautela', 'Rebajan la certeza de una afirmación. En inglés académico esto se llama «hedging».'],
    'pasiva' => ['Voz pasiva', 'Pone en primer plano la acción o el resultado y no a quien lo hizo.'],
    'nominal' => ['Nominalizaciones', 'Sustantivos formados a partir de un verbo o un adjetivo. Si la oración resulta densa, vuelva al verbo original.'],
    'reporte' => ['Verbos para citar', 'Atribuyen una idea a su autor e indican cuánto se compromete con ella.']];

const CONECTORES = ['contraste' => ['however', 'nevertheless', 'nonetheless', 'whereas', 'in contrast', 'by contrast', 'conversely', 'on the other hand', 'on the contrary', 'rather than', 'but'],
    'consecuencia' => ['therefore', 'thus', 'consequently', 'as a result', 'accordingly', 'hence', 'so that'], 'adicion' => ['furthermore', 'moreover', 'in addition', 'additionally'],
    'ejemplo' => ['for example', 'for instance', 'such as'], 'causa' => ['because', 'due to', 'owing to'], 'concesion' => ['although', 'even though', 'even if', 'despite', 'in spite of'],
    'condicion' => ['unless', 'provided that', 'if'], 'orden' => ['first,', 'second,', 'third,', 'fourth,', 'finally,', 'firstly', 'secondly', 'thirdly', 'lastly', 'in short', 'in brief', 'in conclusion']];
const RELACIONES = ['contraste' => 'a contrast', 'consecuencia' => 'a consequence', 'adicion' => 'an additional point', 'ejemplo' => 'an example', 'causa' => 'a cause', 'concesion' => 'a fact that does not prevent another', 'condicion' => 'a condition', 'orden' => 'the order of the ideas'];
const CAUTELAS = ['may', 'might', 'could', 'perhaps', 'possibly', 'probably', 'apparently', 'presumably', 'arguably', 'seem to', 'seems to', 'seemed to', 'seem', 'seems', 'appear to', 'appears to', 'appeared to', 'appears', 'suggest', 'suggests', 'suggested', 'suggesting',
    'tend to', 'tends to', 'tended to', 'likely', 'unlikely', 'potential', 'potentially', 'is possible', 'are possible', 'generally', 'usually', 'often', 'approximately', 'in part', 'partly', 'to some extent', 'to a certain extent', 'consistent with', 'in most cases', 'in general'];
const REPORTE = ['argue', 'claim', 'conclude', 'demonstrate', 'indicate', 'report', 'propose', 'note', 'acknowledge', 'highlight', 'reveal', 'show', 'suggest', 'observe', 'emphasize', 'assert', 'contend', 'maintain that', 'state that', 'find that', 'found that', 'shown', 'according to'];
const PARTICIPIOS = 'made|done|given|taken|seen|shown|known|found|held|kept|left|led|lost|paid|put|read|said|sent|set|told|thought|understood|written|drawn|driven|chosen|begun|broken|built|brought|bought|caught|cut|felt|grown|hidden|laid|meant|met|run|sold|spent|spoken|split|spread|taught|won|worn|undergone|undertaken|withdrawn|borne|bound|overcome|proven|sought|shot|struck|sworn|thrown|woven';
/** Nominalizaciones que no siguen la regla de los sufijos. */
const NOMINALES = ['analysis' => 'analyze', 'analyses' => 'analyze', 'growth' => 'grow', 'failure' => 'fail', 'belief' => 'believe', 'discovery' => 'discover', 'assumption' => 'assume', 'conclusion' => 'conclude', 'comparison' => 'compare', 'decision' => 'decide', 'choice' => 'choose', 'loss' => 'lose', 'knowledge' => 'know',
    'description' => 'describe', 'explanation' => 'explain', 'response' => 'respond', 'reduction' => 'reduce', 'production' => 'produce', 'consumption' => 'consume', 'perception' => 'perceive', 'intervention' => 'intervene', 'interpretation' => 'interpret', 'implementation' => 'implement', 'presentation' => 'present', 'solution' => 'solve',
    'exposure' => 'expose', 'behavior' => 'behave', 'behaviour' => 'behave', 'removal' => 'remove', 'approval' => 'approve', 'proof' => 'prove', 'tendency' => 'tend', 'emphasis' => 'emphasize', 'inclusion' => 'include', 'exclusion' => 'exclude', 'expansion' => 'expand', 'extension' => 'extend', 'division' => 'divide', 'revision' => 'revise',
    'recognition' => 'recognize', 'acquisition' => 'acquire', 'application' => 'apply', 'classification' => 'classify', 'identification' => 'identify', 'modification' => 'modify', 'justification' => 'justify', 'association' => 'associate', 'causation' => 'cause', 'achievement' => 'achieve', 'measurement' => 'measure', 'preference' => 'prefer', 'difference' => 'differ',
    'reference' => 'refer', 'inference' => 'infer', 'transcription' => 'transcribe', 'occurrence' => 'occur', 'significance' => 'significant', 'importance' => 'important', 'absence' => 'absent', 'presence' => 'present', 'reliability' => 'reliable', 'validity' => 'valid', 'variability' => 'variable', 'possession' => 'possess', 'discussion' => 'discuss', 'representation' => 'represent', 'participation' => 'participate'];
const NO_NOMINALES = ['station', 'section', 'nation', 'question', 'position', 'community', 'department', 'apartment', 'moment', 'comment', 'element', 'city', 'quantity', 'fraction', 'science', 'sentence', 'audience', 'instance', 'experience', 'university', 'government', 'document', 'experiment', 'environment', 'identity', 'evidence', 'mention', 'portion', 'motion', 'caution', 'fashion', 'mission', 'version', 'session', 'business', 'witness', 'parliament', 'instrument', 'segment', 'substance', 'finance', 'romance', 'balance', 'distance', 'circumstance', 'conscience', 'condition', 'tradition', 'function', 'option', 'notion', 'region', 'million', 'religion', 'opinion', 'population', 'generation', 'medication', 'vacation', 'location', 'commitment', 'entity', 'facility', 'utility', 'majority', 'minority', 'authority', 'quality', 'reality', 'personality', 'charity', 'security', 'opportunity', 'electricity'];

function palabras_comunes(): array {
    static $c = null;
    if ($c === null) { [$a, $b] = explode("\n", file_get_contents(RAIZ . '/datos/academico/comunes.txt')); $c = [array_flip(explode(' ', $a)), array_flip(explode(' ', $b))]; }
    return $c;
}
/** Verbo o adjetivo del que procede una nominalización, o '' si no lo es. */
function origen_nominal(string $w): string {
    $w = mb_strtolower($w); if (isset(NOMINALES[$w])) return NOMINALES[$w];
    if (str_ends_with($w, 's') && !str_ends_with($w, 'ss')) { $s = substr($w, 0, -1); if (isset(NOMINALES[$s])) return NOMINALES[$s]; $w = $s; }
    if (in_array($w, NO_NOMINALES, true) || strlen($w) < 7) return '';
    [$a, $b] = palabras_comunes();
    foreach (['ation' => ['ate', 'e', ''], 'ition' => ['ite', 'e'], 'tion' => ['te', 't'], 'sion' => ['se', 'de', 'd', 's'], 'ment' => [''], 'ness' => [''], 'ability' => ['able'], 'ibility' => ['ible'], 'ity' => ['e', '']] as $suf => $fin)
        if (str_ends_with($w, $suf)) { $r = substr($w, 0, -strlen($suf)); foreach ($fin as $f) if (strlen($r . $f) > 3 && (isset($a[$r . $f]) || isset($b[$r . $f]))) return $r . $f; if ($suf === 'ness' && str_ends_with($r, 'i') && isset($a[substr($r, 0, -1) . 'y'])) return substr($r, 0, -1) . 'y'; }
    return '';
}

/** Fragmentos [inicio en bytes, largo, tipo, dato] que muestran cada rasgo. */
function detectar(string $p): array {
    static $re = null;
    if ($re === null) {
        $alt = function (array $l) { usort($l, fn($a, $b) => strlen($b) <=> strlen($a)); return implode('|', array_map(fn($x) => str_replace(' ', '\s+', preg_quote($x, '~')), $l)); };
        $rep = []; foreach (REPORTE as $v) { $rep[] = $v; if (!str_contains($v, ' ') && $v !== 'shown') { $e = str_ends_with($v, 'e'); array_push($rep, $v . 's', $v . ($e ? 'd' : 'ed'), $e ? substr($v, 0, -1) . 'ing' : $v . 'ing'); } }
        $re = ['logica' => '~(?<![\p{L}\'’\-])(?:' . $alt(array_merge(...array_values(CONECTORES))) . ')(?![\p{L}\-])~iu', 'cautela' => '~(?<![\p{L}\'’\-])(?:' . $alt(CAUTELAS) . ')(?![\p{L}\-])~u',
            'pasiva' => '~\b(?:am|is|are|was|were|be|been|being)\s+(?:(?:not|also|often|then|thus|only|now|still|never|always|\p{Ll}+ly)\s+){0,2}(?:\p{Ll}{2,}ed|' . PARTICIPIOS . ')\b(?!-)~u', 'reporte' => '~(?<![\p{L}\-])(?:' . $alt($rep) . ')(?![\p{L}\-])~iu'];
    }
    $r = [];
    foreach ($re as $tipo => $x) { preg_match_all($x, $p, $m, PREG_OFFSET_CAPTURE); foreach ($m[0] as [$s, $o]) if (!($tipo === 'pasiva' && preg_match('~\b(?:interested|supposed|used|tired|limited|related|unrelated|united|need|indeed|unmarried|married|skilled|unskilled|aged)$~', $s))) $r[] = [$o, strlen($s), $tipo, $s]; }
    preg_match_all('~(?<![\p{L}\-])\p{L}{6,}(?![\p{L}\-])~u', $p, $m, PREG_OFFSET_CAPTURE);
    foreach ($m[0] as [$s, $o]) if ($v = origen_nominal($s)) $r[] = [$o, strlen($s), 'nominal', $v];
    return $r;
}

/** Palabras poco comunes del documento que no están en el vocabulario ni en el diccionario de la persona. */
function palabras_por_conocer(string $cuerpo, array $entradas, int $max = 24): array {
    [$comunes] = palabras_comunes(); $n = []; $mias = array_flip(columna('SELECT termino FROM diccionario_personal WHERE usuario_id=?', [yo()['id']]));
    foreach ($entradas as $e) foreach (formas($e) as $f) foreach (explode(' ', $f) as $w) $mias[$w] = 1;
    preg_match_all("~(?<![\p{L}\-@./])\p{L}{4,}(?![\p{L}\-@/])~u", $cuerpo, $m); $baja = [];
    foreach ($m[0] as $w) if (preg_match('~^\p{Ll}+$~u', $w)) $baja[$w] = 1; // Los nombres propios nunca aparecen en minúscula.
    foreach ($m[0] as $w) {
        $w = mb_strtolower($w); if (!isset($baja[$w]) || isset($mias[$w])) continue;
        foreach ([$w, preg_replace('/(?:es|s|d|ed|ly|ing)$/', '', $w), preg_replace('/s$/', '', $w), preg_replace('/(?:ing|ed)$/', 'e', $w), preg_replace('/ie[sd]$/', 'y', $w)] as $b) if (isset($comunes[$b])) continue 2;
        $n[preg_replace('/(?<=[^su])s$/', '', $w)] = ($n[preg_replace('/(?<=[^su])s$/', '', $w)] ?? 0) + 1;
    }
    arsort($n); return array_slice($n, 0, $max, true);
}

function frases(string $s): array {
    $s = preg_replace('/^## .*$/m', '', $s);
    $s = preg_replace('/\b(et al|e\.g|i\.e|vs|Fig|Figs|Dr|Mr|Mrs|Ms|Prof|No|pp|cf|ca|approx|St|Eq|Vol|etc|U\.S|U\.K)\./u', '$1․', $s); // Punto que no cierra oración.
    $r = []; foreach (parrafos($s) as $p) foreach (preg_split('/(?<=[.!?])(?:\s*\(?\[?\d[\d,–\- ]*\]?\)?)?\s+(?=[\p{Lu}“"])/u', $p) as $o) { $o = trim(str_replace('․', '.', $o)); if ($o !== '') $r[] = $o; }
    return $r;
}

/** Crea ejercicios con reglas a partir del documento. Devuelve filas para la tabla ejercicios. */
function generar_ejercicios(int $texto, int $por_tipo = 2): int {
    $x = fila('SELECT * FROM textos WHERE id=?', [$texto]); $nivel = rtrim($x['nivel'], '+'); $r = [];
    $fr = array_values(array_filter(frases($x['cuerpo']), fn($f) => ($n = contar_palabras($f)) >= 6 && $n <= 38 && !str_contains($f, '___') && preg_match('/^\p{Lu}/u', $f) && preg_match('/[.!?]$/u', $f) && !preg_match('/https?:|@|\|/', $f)));
    if (!$fr) return 0;
    $det = array_map('detectar', $fr); shuffle_claves($fr, $det); $usadas = [];
    $de = fn($k, $tipo) => array_values(array_filter($det[$k], fn($d) => $d[2] === $tipo));
    $selec = fn(string $buena, array $malas) => tipos_ejercicio()['seleccion']['desde_texto'](implode("\n", [$buena, ...array_slice($malas, 0, 3)]));
    $agrega = function (string $hab, string $tipo, string $en, ?array $d, string $exp) use (&$r) { if ($d && mb_strlen($en) <= 500) $r[] = ['habilidad' => $hab, 'tipo' => $tipo, 'enunciado' => $en, 'datos' => json_encode($d, JSON_UNESCAPED_UNICODE), 'explicacion' => $exp]; };
    $cuantos = function (string $h) use (&$r) { return count(array_filter($r, fn($q) => $q['habilidad'] === $h)); };

    foreach ($fr as $k => $f) { // Relación que expresa un conector.
        if ($cuantos('logica') >= $por_tipo) break;
        foreach ($de($k, 'logica') as $d) {
            $c = mb_strtolower(preg_replace('/\s+/', ' ', $d[3])); $rel = array_key_first(array_filter(CONECTORES, fn($l) => in_array($c, $l, true))); if ($rel === 'orden' || in_array($c, ['but', 'if', 'such as'], true)) continue; $otras = array_diff_key(RELACIONES, [$rel => 1]);
            if ($rel === 'contraste') unset($otras['concesion']); if ($rel === 'concesion') unset($otras['contraste']); if ($rel === 'causa') unset($otras['consecuencia']);
            shuffle($otras); $c = rtrim($c, ',');
            $agrega('logica', 'seleccion', "\"$f\" In this sentence, \"$c\" introduces:", $selec(RELACIONES[$rel], $otras), t('«%s» expresa esta relación entre las dos ideas.', $c)); $usadas[$k] = 1; continue 2;
        }
    }
    $sin = array_values(array_filter(array_keys($fr), fn($k) => !$de($k, 'pasiva') && !preg_match('/\b(?:be|been|is|are|was|were|being)\b/i', $fr[$k]) && contar_palabras($fr[$k]) <= 26));
    $con = array_values(array_filter(array_keys($fr), fn($k) => $de($k, 'pasiva') && contar_palabras($fr[$k]) <= 26));
    for ($i = 0; $i < min($por_tipo, count($con), intdiv(count($sin), 3)); $i++)
        $agrega('pasiva', 'seleccion', 'Which of these sentences uses the passive voice?', $selec($fr[$con[$i]], array_map(fn($k) => $fr[$k], array_slice($sin, 3 * $i, 3))), t('La pasiva es «%s»: una forma de «be» más un participio.', $de($con[$i], 'pasiva')[0][3]));
    foreach ($fr as $k => $f) { // Expresión de cautela.
        if ($cuantos('cautela') >= $por_tipo) break;
        $d = $de($k, 'cautela'); if (count($d) !== 1 || in_array($d[0][3], ['potential', 'often', 'usually', 'approximately'], true) || preg_match('/\b(?:more|less|most|least) likely\b/', $f)) continue;
        $ocupa = array_map('mb_strtolower', array_column($det[$k], 3)); preg_match_all('/(?<![\p{L}\-])\p{Ll}{5,}(?![\p{L}\-])/u', $f, $m);
        $o = array_values(array_diff(array_unique($m[0]), CAUTELAS, $ocupa, ['would', 'should', 'about', 'which', 'their', 'there', 'these', 'those', 'where', 'while', 'some', 'sometimes', 'rarely', 'almost', 'nearly', 'indicate', 'indicates', 'estimated', 'believed'])); if (count($o) < 3) continue; shuffle($o);
        $agrega('cautela', 'seleccion', "\"$f\" Which expression makes this claim more cautious?", $selec($d[0][3], $o), t('«%s» evita presentar la idea como segura.', $d[0][3])); $usadas[$k] = 1;
    }
    $nom = []; foreach ($det as $dd) foreach ($dd as $d) if ($d[2] === 'nominal') $nom[$d[3]] = 1; // Orígenes para usar como distractores.
    $dis = array_unique([...array_keys($nom), 'describe', 'compare', 'develop', 'include', 'require', 'observe', 'provide']); $hechos = [];
    foreach ($fr as $k => $f) {
        if ($cuantos('nominal') >= $por_tipo) break;
        foreach ($de($k, 'nominal') as $d) {
            $w = substr($f, $d[0], $d[1]); if (isset($hechos[$d[3]])) continue; $hechos[$d[3]] = 1; $o = array_values(array_diff($dis, [$d[3]])); shuffle($o);
            $agrega('nominal', 'seleccion', "\"$f\" Which word is \"$w\" formed from?", $selec($d[3], $o), t('%s → %s.', $d[3], $w)); continue 2;
        }
    }
    $ent = filas("SELECT n.termino,n.formas,n.clase,n.academica FROM texto_entradas t JOIN entradas n ON n.id=t.entrada_id WHERE t.texto_id=? AND n.activo=1 AND n.tipo='palabra'", [$texto]); shuffle($ent); usort($ent, fn($a, $b) => ($a['academica'] === '') <=> ($b['academica'] === ''));
    $banco = filas("SELECT termino,clase FROM entradas WHERE activo=1 AND tipo='palabra' AND academica<>'' AND espacio_id IS NULL");
    foreach ($ent as $n) { // Vocabulario en contexto.
        if ($cuantos('termino') >= $por_tipo) break;
        foreach ($fr as $k => $f) if (empty($usadas[$k]) && preg_match('~(?<![\p{L}\-])' . preg_quote($n['termino'], '~') . '(?![\p{L}\-])~u', $f)) {
            $o = array_values(array_filter(array_column(array_filter($banco, fn($b) => $b['clase'] === $n['clase'] && $b['termino'] !== $n['termino']), 'termino'), fn($t) => !str_contains($f, $t) && preg_match('/^[aeiou]/', $t) === preg_match('/^[aeiou]/', $n['termino']))); if (count($o) < 2) continue; shuffle($o);
            $agrega('termino', 'seleccion', 'Which word appeared here in the text? "' . preg_replace('~(?<![\p{L}\-])' . preg_quote($n['termino'], '~') . '(?![\p{L}\-])~u', '___', $f, 1) . '"', $selec($n['termino'], $o), t('El texto usa «%s».', $n['termino'])); $usadas[$k] = 1; break;
        }
    }
    foreach ($fr as $k => $f) if (empty($usadas[$k]) && ($n = contar_palabras($f)) >= 7 && $n <= 12 && preg_match('/^[\p{L}’\' ]+\.$/u', $f)) { $agrega('sintaxis', 'ordenar', 'Put the words in order to rebuild a sentence from the text.', tipos_ejercicio()['ordenar']['desde_texto']($f), t('Busque primero el sujeto y el verbo.')); $usadas[$k] = 1; break; }
    foreach ($fr as $k => $f) if (empty($usadas[$k]) && ($n = contar_palabras($f)) >= 9 && $n <= 22 && !preg_match('/\d/', $f)) { $agrega('parafrasis', 'redactar', "Paraphrase without copying: \"$f\"", ['min' => max(5, (int) round($n * .5)), 'max' => $n + 14, 'ideas' => [], 'modelo' => '', 'fuente' => $f], t('Compare el sentido con el original: ¿dice lo mismo, con la misma seguridad?')); break; }
    $pp = parrafos($x['cuerpo']); $cand = array_filter($pp, fn($p) => ($n = contar_palabras($p)) >= 60 && $n <= 320);
    if ($cand) { $p = $cand[array_rand($cand)]; $ini = implode(' ', array_slice(preg_split('/\s+/', $p), 0, 7)); $agrega('resumen', 'redactar', "Summarize in one or two sentences the paragraph that begins \"$ini...\" (15 to 45 words).", ['min' => 15, 'max' => 45, 'ideas' => [], 'modelo' => '', 'fuente' => $p], t('Compruebe que conservó la idea central y dejó fuera los ejemplos.')); }
    $sec = seccion_de_frases($x['cuerpo']); // Función de cada sección, si el documento tiene subtítulos conocidos.
    if (count($sec) >= 3) { $s = array_rand($sec); $f = $sec[$s][array_rand($sec[$s])]; $o = array_values(array_diff(['Introduction', 'Methods', 'Results', 'Discussion'], [$s])); $agrega('seccion', 'seleccion', "\"$f\" In which section does this sentence appear?", $selec($s, $o), t('Fíjese en lo que hace la oración: presentar el problema, describir el procedimiento, informar datos o interpretarlos.')); }

    en_transaccion(function () use ($r, $texto, $nivel) {
        consulta('UPDATE ejercicios SET activo=0 WHERE texto_id=? AND generado=1', [$texto]);
        $o = 1 + (int) valor('SELECT COALESCE(MAX(orden),0) FROM ejercicios WHERE texto_id=?', [$texto]);
        foreach ($r as $q) insertar('ejercicios', $q + ['texto_id' => $texto, 'nivel' => $nivel, 'orden' => $o++, 'generado' => 1]);
    });
    return count($r);
}
function shuffle_claves(array &$a, array &$b): void { $k = array_keys($a); shuffle($k); $a = array_map(fn($i) => $a[$i], $k); $b = array_map(fn($i) => $b[$i], $k); }
function seccion_de_frases(string $cuerpo): array {
    $mapa = ['introduction' => 'Introduction', 'background' => 'Introduction', 'method' => 'Methods', 'methods' => 'Methods', 'methodology' => 'Methods', 'materials and methods' => 'Methods', 'results' => 'Results', 'findings' => 'Results', 'discussion' => 'Discussion']; $s = null; $r = [];
    foreach (parrafos($cuerpo) as $p) {
        if (str_starts_with($p, '## ')) { $s = $mapa[mb_strtolower(trim(preg_replace('/^[\d. ]+/', '', substr($p, 3)), ' .:'))] ?? null; continue; }
        if ($s) foreach (frases($p) as $f) if (($n = contar_palabras($f)) >= 9 && $n <= 32 && preg_match('/^\p{Lu}.*[.]$/u', $f)) $r[$s][] = $f;
    }
    return $r;
}

// ---------- Elección de lecturas y ejercicios ----------
function academico_activo(): bool { return !es_nino() && config('acad_activo'); }

function buscar_academicos(array $f = [], bool $preferencias = true): array {
    $g = grupos_visibles(); $u = (int) yo()['id'];
    $w = ["x.modulo='academico'", "x.estado='publicado'", mi_texto('x'), 'x.grupo IN (' . implode(',', array_fill(0, count($g), '?')) . ')']; $p = $g;
    $lista = function (string $campo, array $v) use (&$w, &$p) { if ($v) { $w[] = "(x.propietario_id IS NOT NULL OR $campo IN (" . implode(',', array_fill(0, count($v), '?')) . '))'; array_push($p, ...$v); } };
    if ($preferencias) { $lista('x.disciplina_id', config('acad_disciplinas')); $lista('x.doc', config('acad_tipos')); $lista('x.escalon', config('acad_escalones')); }
    foreach (['disciplina' => 'x.disciplina_id', 'doc' => 'x.doc', 'escalon' => 'x.escalon'] as $k => $c) if (!empty($f[$k])) { $w[] = "$c=?"; $p[] = $f[$k]; }
    if (($f['q'] ?? '') !== '') { $b = '%' . addcslashes($f['q'], '%_\\') . '%'; $w[] = '(x.titulo LIKE ? OR x.autor LIKE ?)'; array_push($p, $b, $b); }
    $r = filas("SELECT x.id,x.titulo,x.autor,x.nivel,x.doc,x.escalon,x.palabras,x.origen,x.propietario_id,d.nombre AS disciplina,
        (SELECT COUNT(*) FROM lecturas l WHERE l.texto_id=x.id AND l.usuario_id=$u AND l.terminada IS NOT NULL) AS veces,
        (SELECT ROUND(100*MAX(l.aciertos/NULLIF(l.total,0))) FROM lecturas l WHERE l.texto_id=x.id AND l.usuario_id=$u AND l.terminada IS NOT NULL) AS mejor
        FROM textos x LEFT JOIN disciplinas d ON d.id=x.disciplina_id WHERE " . implode(' AND ', $w) . ' ORDER BY x.id LIMIT 300', $p);
    $n = indice_nivel(config('acad_nivel'));
    usort($r, fn($a, $b) => min(1, $a['veces']) <=> min(1, $b['veces']) ?: abs(indice_nivel($a['nivel']) - $n) <=> abs(indice_nivel($b['nivel']) - $n) ?: $a['id'] <=> $b['id']);
    return $r;
}

/** Primero lo que falta responder o se falló; después se devuelve en el orden del texto. */
function elegir_academicos(int $texto): array {
    $t = filas("SELECT j.id,j.habilidad,j.orden,(SELECT r.correcta FROM respuestas r WHERE r.usuario_id=? AND r.ejercicio_id=j.id ORDER BY r.id DESC LIMIT 1) AS ultima FROM ejercicios j WHERE j.texto_id=? AND j.activo=1 AND j.uso='lectura' ORDER BY j.orden,j.id", [yo()['id'], $texto]);
    $h = config('acad_ejercicios'); $s = $h ? array_filter($t, fn($x) => in_array($x['habilidad'], $h, true)) : $t; if (!$s) $s = $t;
    usort($s, fn($a, $b) => (int) $a['ultima'] <=> (int) $b['ultima'] ?: $a['orden'] <=> $b['orden']);
    $s = array_slice($s, 0, config('acad_preguntas')); usort($s, fn($a, $b) => $a['orden'] <=> $b['orden']);
    return array_map('intval', array_column($s, 'id'));
}

/** Aplica el límite de vocabulario nuevo: las entradas académicas van primero y el resto queda sin resaltar. */
function limitar_vocabulario(array $ent, int $max): array {
    usort($ent, fn($a, $b) => ($a['academica'] === '') <=> ($b['academica'] === '') ?: indice_nivel($b['nivel']) <=> indice_nivel($a['nivel']) ?: $a['id'] <=> $b['id']); $n = 0;
    foreach ($ent as &$e) if ($e['mi_estado'] !== 'conocida' && ++$n > $max) $e['oculta'] = 1;
    return $ent;
}
