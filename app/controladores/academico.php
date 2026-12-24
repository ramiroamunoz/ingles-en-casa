<?php
function exigir_academico(): void { if (!academico_activo()) no_existe(); }

function ruta_academico() {
    exigir_academico();
    $f = ['disciplina' => numero('disciplina'), 'doc' => opcion('doc', array_keys(DOCUMENTOS), ''), 'escalon' => opcion('escalon', array_keys(ESCALONES), ''), 'q' => dato('q', 60)];
    $filtra = (bool) array_filter($f); $l = buscar_academicos($f, !$filtra);
    vista('academico', ['titulo' => t('Lectura académica'), 'f' => $f, 'filtra' => $filtra, 'disciplinas' => lista_disciplinas(),
        'comunes' => array_filter($l, fn($x) => !$x['propietario_id']), 'mios' => array_filter($l, fn($x) => $x['propietario_id']), 'total' => count(buscar_academicos([], false))]);
}

/** Lo llama la ruta «leer» cuando el texto es académico. */
function leer_academico(array $x): void {
    exigir_academico();
    $l = abrir_lectura($x); $id = (int) $x['id'];
    $en = parrafos($x['cuerpo']); $partes = partir($en, ['corta' => 400, 'media' => 800, 'completa' => PHP_INT_MAX][config('acad_extension')]);
    $n = max(1, min(count($partes), numero('parte', 1))); $an = config('acad_analisis');
    $marcas = []; if ($an !== 'no') foreach ($partes[$n - 1] as $i => $p) if (!str_starts_with($p, '## ')) $marcas[$i] = detectar($p);
    $ent = entradas_de_texto($id); $res = [];
    foreach ($marcas as $i => $ms) foreach ($ms as $m) { $w = mb_strtolower(substr($en[$i], $m[0], $m[1])); $res[$m[2]][$m[2] === 'nominal' ? "$w ($m[3])" : rtrim($w, ',')] = ($res[$m[2]][$m[2] === 'nominal' ? "$w ($m[3])" : rtrim($w, ',')] ?? 0) + 1; }
    vista('leer_academico', ['titulo' => $x['titulo'], 'x' => $x, 'lectura' => $l, 'parrafos' => $partes[$n - 1], 'es' => parrafos($x['traduccion']), 'parte' => $n, 'partes' => count($partes), 'marcas' => $marcas, 'resumen' => $res,
        'entradas' => limitar_vocabulario($ent, config('acad_vocabulario')), 'oraciones' => $an !== 'no' && $n === count($partes) ? oraciones_de($id) : [], 'completo' => $an === 'completo',
        'nuevas' => $x['propietario_id'] ? palabras_por_conocer(implode("\n\n", $partes[$n - 1]), $ent) : [],
        'ejercicios' => ejercicios_de($l), 'hechas' => array_column(filas('SELECT ejercicio_id,respuesta,solucion,explicacion,correcta FROM respuestas WHERE lectura_id=?', [$l['id']]), null, 'ejercicio_id')]);
}

function ruta_academico_diccionario() {
    exigir_academico();
    $f = ['categoria' => opcion('categoria', array_keys(CATEGORIAS_ACAD), ''), 'estado' => opcion('estado', ['sin', ...array_keys(ESTADOS)], ''), 'q' => dato('q', 60)];
    $w = ["n.activo=1", "n.academica<>''", mi_espacio('n')]; $p = [yo()['id']];
    if ($f['categoria']) { $w[] = 'n.academica=?'; $p[] = $f['categoria']; }
    if ($f['estado'] === 'sin') $w[] = 'd.id IS NULL'; elseif ($f['estado']) { $w[] = 'd.estado=?'; $p[] = $f['estado']; }
    if ($f['q'] !== '') { $b = '%' . addcslashes($f['q'], '%_\\') . '%'; $w[] = '(n.termino LIKE ? OR EXISTS (SELECT 1 FROM acepciones a WHERE a.entrada_id=n.id AND a.significado LIKE ?))'; array_push($p, $b, $b); }
    vista('academico_diccionario', ['titulo' => t('Diccionario académico'), 'f' => $f, 'lista' => filas('SELECT n.id,n.termino,n.nivel,n.academica,n.funcion,d.estado AS mi_estado,(SELECT significado FROM acepciones a WHERE a.entrada_id=n.id ORDER BY orden,id LIMIT 1) AS significado
        FROM entradas n LEFT JOIN diccionario_personal d ON d.usuario_id=? AND d.termino=n.termino WHERE ' . implode(' AND ', $w) . ' ORDER BY FIELD(n.academica,\'' . implode("','", array_keys(CATEGORIAS_ACAD)) . '\'),n.termino LIMIT 500', $p)]);
}

// ---------- Documentos propios: solo los ve quien los agrega ----------
function mi_documento(int $id): array { return fila('SELECT * FROM textos WHERE id=? AND propietario_id=?', [$id, yo()['id']]) ?? no_existe(); }
function ver_documento(array $x): void { vista('documento', ['titulo' => $x['id'] ? t('Editar documento') : t('Agregar un documento'), 'x' => $x, 'disciplinas' => lista_disciplinas()]); }
function ruta_documento() {
    exigir_academico();
    ver_documento(numero('id') ? mi_documento(numero('id')) : ['id' => 0, 'titulo' => '', 'autor' => '', 'referencia' => '', 'cuerpo' => '', 'bibliografia' => '', 'doc' => 'articulo', 'disciplina_id' => '', 'escalon' => 'avanzado', 'nivel' => config('acad_nivel')]);
}
function ruta_documento_guardar() {
    exigir_academico(); $id = numero('id'); $viejo = $id ? mi_documento($id) : null;
    $crudo = dato('cuerpo', 200000); [$cuerpo, $bib] = ordenar_texto($crudo); $bib2 = dato('bibliografia', 200000);
    $dis = numero('disciplina_id'); $dis = isset(lista_disciplinas()[$dis]) ? $dis : null; $nueva = dato('disciplina_nueva', 80);
    $d = ['titulo' => dato('titulo', 160), 'autor' => dato('autor', 160), 'referencia' => dato('referencia', 2000), 'cuerpo' => $cuerpo, 'bibliografia' => trim($bib2 . "\n" . $bib), 'doc' => opcion('doc', array_keys(DOCUMENTOS), 'articulo'),
        'escalon' => opcion('escalon', array_keys(ESCALONES), 'avanzado'), 'nivel' => opcion('nivel', ['B1', 'B2', 'C1', 'C2'], 'B2'), 'disciplina_id' => $dis];
    $n = contar_palabras($cuerpo); $error = $d['titulo'] === '' ? t('Escriba el título del documento.') : ($n < 40 ? t('El texto es muy corto: tiene %d palabras y se necesitan al menos 40.', $n) : '');
    if ($error) { aviso($error, 'mal'); ver_documento(['id' => $id, 'cuerpo' => $crudo, 'bibliografia' => $bib2] + $d); return; }
    if ($nueva !== '' && puede('configurar')) $d['disciplina_id'] = disciplina_id($nueva, (int) yo()['espacio_id'] === 1 ? null : (int) yo()['espacio_id']);
    $cambio = !$viejo || $viejo['cuerpo'] !== $cuerpo; $d['palabras'] = $n;
    if ($id) actualizar('textos', $d, $id);
    else $id = insertar('textos', $d + ['espacio_id' => yo()['espacio_id'], 'propietario_id' => yo()['id'], 'modulo' => 'academico', 'grupo' => yo()['grupo'], 'tipo' => 'academico', 'origen' => 'importado', 'estado' => 'publicado',
        'traduccion' => '', 'glosario' => '', 'dibujos' => '', 'licencia' => '']);
    if ($cambio) {
        consulta('DELETE FROM texto_entradas WHERE texto_id=?', [$id]); vincular_vocabulario($id, true); $q = generar_ejercicios($id);
        consulta('DELETE FROM lecturas WHERE texto_id=? AND terminada IS NULL', [$id]);
        aviso(t('Documento guardado. Palabras: %d. Ejercicios creados: %d.', $n, $q));
    } else aviso(t('Cambios guardados.'));
    if (mb_strlen($crudo) >= 200000) aviso(t('El documento era muy largo y se recortó. Agregue el resto como otro documento.'), 'mal');
    ir('leer', ['id' => $id]);
}
function ruta_documento_accion() {
    exigir_academico(); $x = mi_documento(numero('id'));
    if (dato('accion') === 'borrar') { consulta('DELETE FROM textos WHERE id=?', [$x['id']]); aviso(t('Documento borrado. Sus resultados se conservan.')); ir('academico'); }
    consulta('DELETE FROM lecturas WHERE texto_id=? AND terminada IS NULL', [$x['id']]);
    aviso(t('Ejercicios creados: %d.', generar_ejercicios((int) $x['id']))); header('Location: ' . url('leer', ['id' => $x['id'], 'parte' => 999]) . '#preguntas', true, 303); exit;
}

function ruta_disciplinas() { vista('disciplinas', ['titulo' => t('Disciplinas'), 'lista' => filas('SELECT d.*,(SELECT COUNT(*) FROM textos x WHERE x.disciplina_id=d.id AND x.propietario_id IS NULL) AS usos FROM disciplinas d WHERE ' . mi_espacio('d') . ' ORDER BY nombre')]); }
function ruta_disciplina_guardar() {
    $id = numero('id'); $n = dato('nombre', 80); $esp = (int) yo()['espacio_id'] === 1 ? null : (int) yo()['espacio_id'];
    if ($n === '') { aviso(t('Escriba el nombre de la disciplina.'), 'mal'); ir('disciplinas'); }
    if ($id) { $d = fila('SELECT * FROM disciplinas WHERE id=?', [$id]); if (!$d || !puede_editar_contenido($d)) no_existe(); actualizar('disciplinas', ['nombre' => $n, 'activo' => numero('activo') ? 1 : 0], $id); aviso(t('Cambios guardados.')); }
    else { disciplina_id($n, $esp); aviso(t('Disciplina agregada.')); }
    ir('disciplinas');
}
