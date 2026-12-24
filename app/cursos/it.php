<?php
// Curso de italiano. Mismas claves que en.php; las explicaciones están en ese archivo y en curso.php.
return [
'id' => 'it', 'archivo' => 'italiano', 'espacio' => 'Italiano en casa',
'acentos' => ['it-IT' => 'Italia', 'it-CH' => 'Suiza italiana'],
// El programa se escribió para inglés: aquí se cambian las palabras que nombran ese idioma. Primero se busca la más larga.
'textos' => [
  'es' => ['En inglés académico esto se llama «hedging».' => 'En lingüística esto se llama atenuación o «hedging».', 'Phrasal verbs formales' => 'Verbos con preposición', 'Collocations' => 'Colocaciones', 'collocations' => 'colocaciones',
    'Phrasal verbs' => 'Verbos con partícula', 'phrasal verbs' => 'verbos con partícula', 'Phrasal verb' => 'Verbo con partícula', 'phrasal verb' => 'verbo con partícula', 'Inglés' => 'Italiano', 'inglés' => 'italiano'],
  'en' => ['In academic English this is called hedging.' => 'Linguists call this hedging.', 'Formal phrasal verbs' => 'Verbs with prepositions',
    'Phrasal verbs' => 'Particle verbs', 'phrasal verbs' => 'particle verbs', 'Phrasal verb' => 'Particle verb', 'phrasal verb' => 'particle verb', 'English' => 'Italian']],
'palabra' => "\p{L}+['’](?=\p{L})|\p{L}+", 'elide' => true,
// Se acepta «perchè» por «perché» y «citta'» por «città»: en muchos teclados no hay vocales con acento grave.
'igualar' => fn(string $s) => strtr(preg_replace_callback("/([aeiou])['’](?=\s|$)/u", fn($m) => ['a' => 'à', 'e' => 'è', 'i' => 'ì', 'o' => 'ò', 'u' => 'ù'][$m[1]], $s), ['é' => 'è', 'á' => 'à', 'í' => 'ì', 'ó' => 'ò', 'ú' => 'ù']),
'vf' => ['Vero', 'Falso'],
'clase_verbo' => 'verbo con partícula',
'usos' => ['S' => 'Con objeto', 'I' => 'Pronominal', 'N' => 'Sin objeto'],
'usos_ayuda' => [
    'S' => 'El objeto va después de la partícula o en medio (mettere giù il telefono, mettere il telefono giù). El pronombre se une al infinitivo o va antes del verbo: metterlo giù, lo metto giù.',
    'I' => 'Los pronombres (ci, ne, la, se) forman parte del verbo y cambian su significado: me ne vado, ce la faccio.',
    'N' => 'No lleva objeto directo: la acción recae en el propio sujeto.'],
'muestra' => 'Ma la volpe, col suo balzo, ha raggiunto il quieto Fido. «Perché è così?», chiese. 1 I l, 0 O',
'reglas' => [
  'CONECTORES' => ['contraste' => ['tuttavia', 'però', 'eppure', 'invece', 'al contrario', 'viceversa', "d'altra parte", 'piuttosto che', 'bensì', 'mentre', 'ma'],
    'consecuencia' => ['quindi', 'dunque', 'pertanto', 'perciò', 'di conseguenza', 'per questo motivo', 'per questa ragione', 'ne consegue che', 'sicché'], 'adicion' => ['inoltre', 'per di più', 'oltre a ciò', 'in aggiunta'],
    'ejemplo' => ['per esempio', 'ad esempio'], 'causa' => ['poiché', 'siccome', 'dato che', 'giacché', 'a causa di', 'a causa della', 'a causa del', 'a causa dei', 'a causa delle', "a causa dell'", 'perché'], 'concesion' => ['sebbene', 'benché', 'nonostante', 'malgrado', 'anche se'],
    'condicion' => ['a meno che', 'purché', 'a condizione che', 'qualora', 'se'], 'orden' => ['in primo luogo', 'in secondo luogo', 'in terzo luogo', 'infine', 'innanzitutto', 'anzitutto', 'in sintesi', 'in breve', 'in conclusione', 'da un lato', "dall'altro"]],
  'RELACIONES' => ['contraste' => 'un contrasto', 'consecuencia' => 'una conseguenza', 'adicion' => "un'idea in più", 'ejemplo' => 'un esempio', 'causa' => 'una causa', 'concesion' => "un fatto che non ne impedisce un altro", 'condicion' => 'una condizione', 'orden' => "l'ordine delle idee"],
  'CAUTELAS' => ['potrebbe', 'potrebbero', 'può darsi', 'forse', 'probabilmente', 'presumibilmente', 'verosimilmente', 'apparentemente', 'potenzialmente', 'è possibile', 'è probabile', 'probabile', 'probabili', 'sembra', 'sembrano', 'sembrava', 'sembrerebbe', 'sembrerebbero', 'pare', 'parrebbe', 'suggerisce', 'suggeriscono',
    'tende a', 'tendono a', 'tende ad', 'tendono ad', 'in genere', 'in generale', 'generalmente', 'di solito', 'spesso', 'in parte', 'in una certa misura', 'nella maggior parte dei casi', 'per lo più', 'si direbbe'],
  'REPORTE' => (function () { $r = ['secondo gli autori', 'secondo i risultati']; // Raíz => conjugación: a (-are), e (-ere), i (-ire), isc (-isco)
    foreach (['afferm' => 'a', 'dimostr' => 'a', 'osserv' => 'a', 'sottoline' => 'a', 'rivel' => 'a', 'segnal' => 'a', 'ipotizz' => 'a', 'evidenzi' => 'a', 'indic' => 'a', 'conclud' => 'e', 'riconosc' => 'e', 'sugger' => 'isc', 'rifer' => 'isc'] as $v => $c)
        array_push($r, ...match ($c) { 'a' => [$v . 'a', $v . 'ano', $v . 'ato', $v . 'ava', $v . 'avano', $v . 'ando'], 'e' => [$v . 'e', $v . 'ono', $v . 'eva', $v . 'endo'], 'isc' => [$v . 'isce', $v . 'iscono', $v . 'ito', $v . 'iva'] });
    return array_merge($r, ['sostiene', 'sostengono', 'sosteneva', 'sostenuto', 'ritiene', 'ritengono', 'propone', 'propongono', 'proposto', 'concluso', 'mostrano', 'ha mostrato', 'hanno mostrato', 'mostra che', 'ammette', 'ammettono']); })(),
  // Raíces de participios irregulares; se les agrega o, a, i, e.
  'PARTICIPIOS' => 'fatt|dett|scritt|descritt|iscritt|lett|vist|previst|pres|mess|chius|apert|offert|copert|scopert|chiest|richiest|post|compost|espost|propost|impost|rott|tradott|prodott|ridott|condott|introdott|dedott|indott|tratt|estratt|raccolt|accolt|tolt|sciolt|scelt|risolt|svolt|coinvolt|dipint|spint|vint|aggiunt|raggiunt|assunt|decis|divis|uccis|inclus|esclus|conclus|diffus|difes|spes|sospes|compres|sorpres|appres|ripres|intes|acces|pers|espress|ammess|permess|promess|trasmess|commess|concess|discuss|moss|rimoss|promoss|corrett|elett|protett|costrett|distrutt|redatt|cott|res|sottopost|definit',
  'NOMINALES' => ['analisi' => 'analizzare', 'crescita' => 'crescere', 'scoperta' => 'scoprire', 'scelta' => 'scegliere', 'perdita' => 'perdere', 'conoscenza' => 'conoscere', 'conoscenze' => 'conoscere', 'ricerca' => 'ricercare', 'risposta' => 'rispondere', 'risposte' => 'rispondere', 'decisione' => 'decidere', 'decisioni' => 'decidere',
    'conclusione' => 'concludere', 'conclusioni' => 'concludere', 'comprensione' => 'comprendere', 'discussione' => 'discutere', 'espressione' => 'esprimere', 'riflessione' => 'riflettere', 'riflessioni' => 'riflettere', 'descrizione' => 'descrivere', 'produzione' => 'produrre', 'riduzione' => 'ridurre', 'introduzione' => 'introdurre',
    'traduzione' => 'tradurre', 'traduzioni' => 'tradurre', 'percezione' => 'percepire', 'soluzione' => 'risolvere', 'soluzioni' => 'risolvere', 'distinzione' => 'distinguere', 'costruzione' => 'costruire', 'protezione' => 'proteggere', 'lettura' => 'leggere', 'scrittura' => 'scrivere', 'aumento' => 'aumentare', 'confronto' => 'confrontare', 'sviluppo' => 'sviluppare',
    'movimento' => 'muovere', 'differenza' => 'differire', 'differenze' => 'differire', 'presenza' => 'presente', 'assenza' => 'assente', 'importanza' => 'importante', 'frequenza' => 'frequente', 'evidenza' => 'evidente', 'tendenza' => 'tendere', 'dipendenza' => 'dipendere', 'influenza' => 'influenzare', 'resistenza' => 'resistere',
    'ricchezza' => 'ricco', 'ricchezze' => 'ricco', 'stanchezza' => 'stanco', 'capacità' => 'capace', 'felicità' => 'felice', 'velocità' => 'veloce', 'semplicità' => 'semplice', 'necessità' => 'necessario', 'libertà' => 'libero', 'povertà' => 'povero', 'proposta' => 'proporre', 'richiesta' => 'richiedere', 'prova' => 'provare', 'scambio' => 'scambiare', 'scambi' => 'scambiare'],
  'NO_NOMINALES' => ['stazione', 'stazioni', 'condizione', 'condizioni', 'tradizione', 'tradizioni', 'popolazione', 'popolazioni', 'appartamento', 'appartamenti', 'dipartimento', 'qualità', 'quantità', 'carezza', 'creatura', 'creature', 'temperatura', 'generazione', 'generazioni', 'situazione', 'situazioni', 'reputazione', 'vocazione', 'autorità', 'università', 'comunità', 'carità', 'località', 'associazione', 'associazioni', 'medicamento', 'postazione']],
'pasiva' => fn(string $irr) => "~(?<!\bsi\s|\bmi\s|\bti\s|\bci\s|\bvi\s|\bs['’])\b(?:(?:è|sono|era|erano|fu|furono|sarà|saranno|sarebbe|sarebbero|sia|siano|fosse|fossero|essere|esser|essendo|siamo|eravamo)(?:\s+stat[oaie])?|viene|vengono|veniva|venivano|venne|vennero|verrà|verranno|venga|vengano|venire)\s+(?:(?:non|anche|spesso|poi|così|solo|ora|ancora|sempre|mai|già|quasi|\p{Ll}+mente)\s+){0,2}(?:\p{Ll}{2,}(?:at|ut|it)|$irr)[oaie]\b(?!-)~u",
'no_pasiva' => '~\b(?:stat|andat|venut|nat|arrivat|partit|uscit|entrat|tornat|ritornat|rientrat|cadut|salit|riuscit|piaciut|cresciut|sembrat|bastat|costat|accadut|avvenut|passat|cambiat|diventat|divenut|durat|scappat|fuggit|restat|vissut|dovut|potut|volut|interessat|preoccupat|abituat|dotat|sposat|gratuit|solit|infinit|squisit|subit|privat|adat|ammalat|innamorat|sbagliat|passeggiat|insolit|perit|sparit|morat)[oaie]$~u',
'cerca_pasiva' => '/\b(?:è|sono|era|erano|fu|furono|sarà|saranno|sia|siano|fosse|essere|viene|vengono|veniva|venivano)\b/iu',
'sufijos' => ['azione' => ['are'], 'azioni' => ['are'], 'izione' => ['ire'], 'izioni' => ['ire'], 'amento' => ['are'], 'amenti' => ['are'], 'imento' => ['ire', 'ere'], 'imenti' => ['ire', 'ere'], 'abilità' => ['abile'], 'ibilità' => ['ibile'], 'ità' => ['e', 'o'], 'ezza' => ['o', 'e']],
'raices' => function (string $w) { $b = preg_replace('/(?:amente|mente|[aeiouàèéìòù])$/u', '', $w); return [$w, $b, $b . 'o', $b . 'a', $b . 'e', $b . 'i']; },
'singular' => fn(string $w) => $w,
'conectores_no' => ['ma', 'se', 'perché', 'mentre'], 'cautela_no' => ['spesso', 'di solito', 'probabile', 'probabili'], 'cautela_salvo' => '/\bcaso\b/u',
'no_distractor' => ['dovrebbe', 'vorrebbe', 'sarebbe', 'questo', 'questa', 'quella', 'quello', 'quale', 'quali', 'anche', 'quando', 'dove', 'quasi', 'circa', 'talvolta', 'raramente', 'alcuni', 'alcune', 'indica', 'indicano', 'stimato', 'della', 'delle', 'degli', 'dalla', 'dalle', 'nella', 'nelle', 'sulla', 'sulle'],
'verbos' => ['descrivere', 'confrontare', 'sviluppare', 'includere', 'richiedere', 'osservare', 'fornire'],
'ser' => 'essere» o «venire',
'enunciados' => ['logica' => '"%s" In questa frase, "%s" introduce:', 'pasiva' => 'Quale di queste frasi usa la forma passiva?', 'cautela' => '"%s" Quale espressione rende più prudente questa affermazione?', 'nominal' => '"%s" Da quale parola deriva "%s"?',
    'termino' => 'Quale parola compariva qui nel testo? "%s"', 'sintaxis' => 'Metti in ordine le parole per ricostruire una frase del testo.', 'parafrasis' => 'Riformula senza copiare: "%s"', 'resumen' => 'Riassumi in una o due frasi il paragrafo che inizia con "%s..." (da 15 a 45 parole).', 'seccion' => '"%s" In quale sezione compare questa frase?'],
'secciones' => ['introduzione' => 'Introduzione', 'metodo' => 'Metodo', 'metodi' => 'Metodo', 'metodologia' => 'Metodo', 'materiali e metodi' => 'Metodo', 'risultati' => 'Risultati', 'discussione' => 'Discussione'],
];
