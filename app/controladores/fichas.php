<?php
const MODULOS = ['phrasal' => ['Phrasal verbs', "'phrasal'"], 'expresiones' => ['Frases y expresiones', "'expresion','conector'"]];

function ruta_fichas() {
    if (es_nino()) no_existe();
    $m = opcion('modulo', array_keys(MODULOS), 'phrasal');
    $f = ['nivel' => opcion('nivel', NIVELES, ''), 'estado' => opcion('estado', ['sin', ...array_keys(ESTADOS)], ''), 'uso' => opcion('uso', ['S', 'I', 'N'], ''), 'q' => dato('q', 60)];
    $w = ['n.activo=1', 'n.tipo IN (' . MODULOS[$m][1] . ')', mi_espacio('n'), "(n.academica='' OR n.uso<>'' OR n.estructura<>'')"]; $p = [yo()['id']];
    if ($f['nivel']) { $w[] = 'n.nivel=?'; $p[] = $f['nivel']; }
    if ($f['uso'] && $m === 'phrasal') { $w[] = 'n.uso=?'; $p[] = $f['uso']; }
    if ($f['estado'] === 'sin') $w[] = 'd.id IS NULL'; elseif ($f['estado']) { $w[] = 'd.estado=?'; $p[] = $f['estado']; }
    if ($f['q'] !== '') { $w[] = '(n.termino LIKE ? OR EXISTS (SELECT 1 FROM acepciones a WHERE a.entrada_id=n.id AND a.significado LIKE ?))'; $b = '%' . addcslashes($f['q'], '%_\\') . '%'; array_push($p, $b, $b); }
    vista('fichas', ['titulo' => t(MODULOS[$m][0]), 'm' => $m, 'f' => $f, 'lista' => filas('SELECT n.id,n.termino,n.nivel,n.uso,n.tipo,d.estado AS mi_estado,
        (SELECT significado FROM acepciones a WHERE a.entrada_id=n.id ORDER BY orden,id LIMIT 1) AS significado,(SELECT COUNT(*) FROM acepciones a WHERE a.entrada_id=n.id) AS cuantas
        FROM entradas n LEFT JOIN diccionario_personal d ON d.usuario_id=? AND d.termino=n.termino WHERE ' . implode(' AND ', $w) . ' ORDER BY n.nivel,n.termino LIMIT 500', $p)]);
}
function ruta_ficha() {
    $n = entrada_visible(numero('id')) ?? no_existe();
    $m = $n['tipo'] === 'phrasal' ? 'phrasal' : 'expresiones';
    vista('ficha', ['desde' => dato('desde') === 'academico' || ($n['academica'] !== '' && $n['uso'] . $n['estructura'] === '') ? 'academico' : '', 'titulo' => $n['termino'], 'n' => $n, 'm' => $m,
        'mio' => fila('SELECT * FROM diccionario_personal WHERE usuario_id=? AND termino=?', [yo()['id'], $n['termino']]),
        'errores' => filas('SELECT * FROM correcciones WHERE entrada_id=?', [$n['id']]),
        'textos' => filas("SELECT x.id,x.titulo,x.nivel FROM texto_entradas t JOIN textos x ON x.id=t.texto_id WHERE t.entrada_id=? AND x.estado='publicado' AND " . mi_texto('x') . ' ORDER BY x.nivel', [$n['id']])]);
}
