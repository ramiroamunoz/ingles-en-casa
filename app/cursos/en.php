<?php
// Curso de inglés. Las reglas reconocen rasgos del idioma sin IA; señalan lo que casi siempre es correcto.
return [
'id' => 'en', 'archivo' => 'ingles', 'espacio' => 'Inglés en casa',
'acentos' => ['en-US' => 'Americano', 'en-GB' => 'Británico'],
'textos' => [], // Cambios de vocabulario en la interfaz. El inglés es el curso original y no necesita ninguno.
'palabra' => "[\p{L}]+(?:['’\-][\p{L}]+)*", 'elide' => false, 'igualar' => null, 'vf' => ['True', 'False'],
'clase_verbo' => 'phrasal verb',
'usos' => ['S' => 'Separable', 'I' => 'Inseparable', 'N' => 'Sin objeto'],
'usos_ayuda' => [
    'S' => 'El objeto puede ir al final o en medio. Un pronombre (it, them, him) va siempre en medio.',
    'I' => 'Las partes no se separan. El objeto y los pronombres van al final.',
    'N' => 'No lleva objeto directo: la acción recae en el propio sujeto.'],
'muestra' => 'The quick brown fox jumps over the lazy dog. “I found out why,” she said. 1 I l, 0 O',
'reglas' => [
  'CONECTORES' => ['contraste' => ['however', 'nevertheless', 'nonetheless', 'whereas', 'in contrast', 'by contrast', 'conversely', 'on the other hand', 'on the contrary', 'rather than', 'but'],
    'consecuencia' => ['therefore', 'thus', 'consequently', 'as a result', 'accordingly', 'hence', 'so that'], 'adicion' => ['furthermore', 'moreover', 'in addition', 'additionally'],
    'ejemplo' => ['for example', 'for instance', 'such as'], 'causa' => ['because', 'due to', 'owing to'], 'concesion' => ['although', 'even though', 'even if', 'despite', 'in spite of'],
    'condicion' => ['unless', 'provided that', 'if'], 'orden' => ['first,', 'second,', 'third,', 'fourth,', 'finally,', 'firstly', 'secondly', 'thirdly', 'lastly', 'in short', 'in brief', 'in conclusion']],
  'RELACIONES' => ['contraste' => 'a contrast', 'consecuencia' => 'a consequence', 'adicion' => 'an additional point', 'ejemplo' => 'an example', 'causa' => 'a cause', 'concesion' => 'a fact that does not prevent another', 'condicion' => 'a condition', 'orden' => 'the order of the ideas'],
  'CAUTELAS' => ['may', 'might', 'could', 'perhaps', 'possibly', 'probably', 'apparently', 'presumably', 'arguably', 'seem to', 'seems to', 'seemed to', 'seem', 'seems', 'appear to', 'appears to', 'appeared to', 'appears', 'suggest', 'suggests', 'suggested', 'suggesting',
    'tend to', 'tends to', 'tended to', 'likely', 'unlikely', 'potential', 'potentially', 'is possible', 'are possible', 'generally', 'usually', 'often', 'approximately', 'in part', 'partly', 'to some extent', 'to a certain extent', 'consistent with', 'in most cases', 'in general'],
  'REPORTE' => (function () { $r = []; foreach (['argue', 'claim', 'conclude', 'demonstrate', 'indicate', 'report', 'propose', 'note', 'acknowledge', 'highlight', 'reveal', 'show', 'suggest', 'observe', 'emphasize', 'assert', 'contend', 'maintain that', 'state that', 'find that', 'found that', 'shown', 'according to'] as $v) { $r[] = $v; if (!str_contains($v, ' ') && $v !== 'shown') { $e = str_ends_with($v, 'e'); array_push($r, $v . 's', $v . ($e ? 'd' : 'ed'), $e ? substr($v, 0, -1) . 'ing' : $v . 'ing'); } } return $r; })(),
  'PARTICIPIOS' => 'made|done|given|taken|seen|shown|known|found|held|kept|left|led|lost|paid|put|read|said|sent|set|told|thought|understood|written|drawn|driven|chosen|begun|broken|built|brought|bought|caught|cut|felt|grown|hidden|laid|meant|met|run|sold|spent|spoken|split|spread|taught|won|worn|undergone|undertaken|withdrawn|borne|bound|overcome|proven|sought|shot|struck|sworn|thrown|woven',
  // Nominalizaciones que no siguen la regla de los sufijos.
  'NOMINALES' => ['analysis' => 'analyze', 'analyses' => 'analyze', 'growth' => 'grow', 'failure' => 'fail', 'belief' => 'believe', 'discovery' => 'discover', 'assumption' => 'assume', 'conclusion' => 'conclude', 'comparison' => 'compare', 'decision' => 'decide', 'choice' => 'choose', 'loss' => 'lose', 'knowledge' => 'know',
    'description' => 'describe', 'explanation' => 'explain', 'response' => 'respond', 'reduction' => 'reduce', 'production' => 'produce', 'consumption' => 'consume', 'perception' => 'perceive', 'intervention' => 'intervene', 'interpretation' => 'interpret', 'implementation' => 'implement', 'presentation' => 'present', 'solution' => 'solve',
    'exposure' => 'expose', 'behavior' => 'behave', 'behaviour' => 'behave', 'removal' => 'remove', 'approval' => 'approve', 'proof' => 'prove', 'tendency' => 'tend', 'emphasis' => 'emphasize', 'inclusion' => 'include', 'exclusion' => 'exclude', 'expansion' => 'expand', 'extension' => 'extend', 'division' => 'divide', 'revision' => 'revise',
    'recognition' => 'recognize', 'acquisition' => 'acquire', 'application' => 'apply', 'classification' => 'classify', 'identification' => 'identify', 'modification' => 'modify', 'justification' => 'justify', 'association' => 'associate', 'causation' => 'cause', 'achievement' => 'achieve', 'measurement' => 'measure', 'preference' => 'prefer', 'difference' => 'differ',
    'reference' => 'refer', 'inference' => 'infer', 'transcription' => 'transcribe', 'occurrence' => 'occur', 'significance' => 'significant', 'importance' => 'important', 'absence' => 'absent', 'presence' => 'present', 'reliability' => 'reliable', 'validity' => 'valid', 'variability' => 'variable', 'possession' => 'possess', 'discussion' => 'discuss', 'representation' => 'represent', 'participation' => 'participate'],
  'NO_NOMINALES' => ['station', 'section', 'nation', 'question', 'position', 'community', 'department', 'apartment', 'moment', 'comment', 'element', 'city', 'quantity', 'fraction', 'science', 'sentence', 'audience', 'instance', 'experience', 'university', 'government', 'document', 'experiment', 'environment', 'identity', 'evidence', 'mention', 'portion', 'motion', 'caution', 'fashion', 'mission', 'version', 'session', 'business', 'witness', 'parliament', 'instrument', 'segment', 'substance', 'finance', 'romance', 'balance', 'distance', 'circumstance', 'conscience', 'condition', 'tradition', 'function', 'option', 'notion', 'region', 'million', 'religion', 'opinion', 'population', 'generation', 'medication', 'vacation', 'location', 'commitment', 'entity', 'facility', 'utility', 'majority', 'minority', 'authority', 'quality', 'reality', 'personality', 'charity', 'security', 'opportunity', 'electricity']],
'pasiva' => fn(string $irr) => '~\b(?:am|is|are|was|were|be|been|being)\s+(?:(?:not|also|often|then|thus|only|now|still|never|always|\p{Ll}+ly)\s+){0,2}(?:\p{Ll}{2,}ed|' . $irr . ')\b(?!-)~u',
'no_pasiva' => '~\b(?:interested|supposed|used|tired|limited|related|unrelated|united|need|indeed|unmarried|married|skilled|unskilled|aged)$~',
'cerca_pasiva' => '/\b(?:be|been|is|are|was|were|being)\b/i', // Descarta como distractor lo que se parezca a una pasiva.
'sufijos' => ['ation' => ['ate', 'e', ''], 'ition' => ['ite', 'e'], 'tion' => ['te', 't'], 'sion' => ['se', 'de', 'd', 's'], 'ment' => [''], 'ness' => [''], 'ability' => ['able'], 'ibility' => ['ible'], 'ity' => ['e', '']],
'raices' => fn(string $w) => [$w, preg_replace('/(?:es|s|d|ed|ly|ing)$/', '', $w), preg_replace('/s$/', '', $w), preg_replace('/(?:ing|ed)$/', 'e', $w), preg_replace('/ie[sd]$/', 'y', $w)],
'singular' => fn(string $w) => preg_replace('/(?<=[^su])s$/', '', $w),
'conectores_no' => ['but', 'if', 'such as'], 'cautela_no' => ['potential', 'often', 'usually', 'approximately'], 'cautela_salvo' => '/\b(?:more|less|most|least) likely\b/',
'no_distractor' => ['would', 'should', 'about', 'which', 'their', 'there', 'these', 'those', 'where', 'while', 'some', 'sometimes', 'rarely', 'almost', 'nearly', 'indicate', 'indicates', 'estimated', 'believed'],
'verbos' => ['describe', 'compare', 'develop', 'include', 'require', 'observe', 'provide'],
'ser' => 'be',
'enunciados' => ['logica' => '"%s" In this sentence, "%s" introduces:', 'pasiva' => 'Which of these sentences uses the passive voice?', 'cautela' => '"%s" Which expression makes this claim more cautious?', 'nominal' => '"%s" Which word is "%s" formed from?',
    'termino' => 'Which word appeared here in the text? "%s"', 'sintaxis' => 'Put the words in order to rebuild a sentence from the text.', 'parafrasis' => 'Paraphrase without copying: "%s"', 'resumen' => 'Summarize in one or two sentences the paragraph that begins "%s..." (15 to 45 words).', 'seccion' => '"%s" In which section does this sentence appear?'],
'secciones' => ['introduction' => 'Introduction', 'background' => 'Introduction', 'method' => 'Methods', 'methods' => 'Methods', 'methodology' => 'Methods', 'materials and methods' => 'Methods', 'results' => 'Results', 'findings' => 'Results', 'discussion' => 'Discussion'],
];
