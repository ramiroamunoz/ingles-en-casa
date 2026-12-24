<?php
// Importar y exportar: lecturas y ejercicios en texto simple, vocabulario en CSV.

const COLUMNAS_VOCABULARIO = ['termino', 'significado', 'tipo', 'clase', 'nivel', 'ipa', 'formas', 'contexto', 'ejemplo_ingles', 'ejemplo_espanol', 'sinonimos', 'antonimos', 'nota', 'uso', 'estructura', 'academica', 'funcion'];
const COLUMNAS_PERSONAL = ['termino', 'significado', 'estado', 'nota', 'colecciones'];
const CORTE = "\n\n########\n\n";

function una_linea(string $s): string { return trim(preg_replace('/\s+/', ' ', str_replace('|', '/', $s))); }

function pregunta_a_texto(array $q, bool $con_nivel = false): string {
    $l = '[' . $q['habilidad'] . '|' . $q['tipo'] . ($con_nivel ? '|' . $q['nivel'] : '') . '] ' . una_linea($q['enunciado']) . "\n" . tipos_ejercicio()[$q['tipo']]['a_texto']($q['datos']);
    return $l . (trim($q['explicacion']) !== '' ? "\n> " . implode("\n>> ", array_map('una_linea', explode("\n", $q['explicacion']))) : '');
}

function exportar_lectura(int $id): string {
    $x = fila('SELECT x.*,t.nombre AS tema,d.nombre AS disciplina FROM textos x LEFT JOIN temas t ON t.id=x.tema_id LEFT JOIN disciplinas d ON d.id=x.disciplina_id WHERE x.id=?', [$id]);
    $m = ['titulo' => $x['titulo'], 'nivel' => $x['nivel'], 'grupo' => $x['grupo'], 'tipo' => $x['tipo'], 'tema' => $x['tema'] ?? '', 'doc' => $x['doc'], 'disciplina' => $x['disciplina'] ?? '', 'escalon' => $x['escalon'], 'origen' => $x['origen'], 'portada' => $x['portada'], 'autor' => $x['autor'], 'referencia' => $x['referencia'], 'licencia' => $x['licencia']];
    $s = ''; foreach ($m as $k => $v) if ((string) $v !== '') $s .= "$k: " . una_linea($v) . "\n";
    $v = [];
    foreach (filas('SELECT n.* FROM texto_entradas t JOIN entradas n ON n.id=t.entrada_id WHERE t.texto_id=? AND n.activo=1 ORDER BY n.id', [$id]) as $n) {
        $n = completar_entrada($n); $a = $n['acepciones'][0] ?? null; if (!$a) continue; $j = $a['ejemplos'][0] ?? null;
        $clase = ['phrasal' => curso('clase_verbo'), 'expresion' => 'expresión', 'conector' => 'conector'][$n['tipo']] ?? $n['clase'];
        $v[] = rtrim(implode(' | ', array_map('una_linea', [$n['termino'], $n['ipa'], $clase, $n['nivel'], implode(', ', json_decode($n['formas'], true) ?: []), $a['significado'],
            $j ? $j['ingles'] . ($j['espanol'] !== '' ? ' = ' . $j['espanol'] : '') : '', $n['sinonimos'], $n['antonimos'], $n['nota']])), ' |');
    }
    $q = array_map(fn($f) => pregunta_a_texto(leer_ejercicio($f)), filas("SELECT * FROM ejercicios WHERE texto_id=? AND activo=1 AND uso='lectura' ORDER BY orden,id", [$id]));
    foreach (['EN' => $x['cuerpo'], 'ES' => $x['traduccion'], 'DIBUJOS' => $x['dibujos'], 'GLOSARIO' => $x['glosario'], 'ORACIONES' => oraciones_a_texto(oraciones_de($id)), 'BIBLIOGRAFIA' => $x['bibliografia'] ?? '', 'VOCABULARIO' => implode("\n", $v), 'PREGUNTAS' => implode("\n\n", $q)] as $k => $c)
        if (trim($c) !== '') $s .= "== $k\n" . trim(str_replace("\r", '', $c)) . "\n";
    return $s;
}

/** Importa uno o varios textos. Cada uno se guarda completo o no se guarda. Devuelve [ids, errores]. */
function importar_lecturas_archivo(string $s, ?int $espacio): array {
    $ids = $err = [];
    foreach (preg_split('/^########\s*$/m', a_utf8($s)) as $k => $b) {
        if (trim($b) === '') continue;
        try {
            $r = interpretar_lectura(trim($b)); $m = $r['meta'];
            if (empty($m['titulo']) || trim($r['EN']) === '') throw new RuntimeException(t('falta el título o la sección == EN'));
            if (!in_array($m['nivel'] ?? '', NIVELES, true)) throw new RuntimeException(t('el nivel debe ser uno de A1 a C2'));
            if (isset($m['grupo']) && !isset(GRUPOS[$m['grupo']])) throw new RuntimeException(t('el grupo debe ser: %s', implode(', ', array_keys(GRUPOS))));
            if (isset($m['tipo']) && !isset(TIPOS_TEXTO[$m['tipo']])) throw new RuntimeException(t('el tipo debe ser: %s', implode(', ', array_keys(TIPOS_TEXTO))));
            if (isset($m['doc']) && !isset(DOCUMENTOS[$m['doc']])) throw new RuntimeException(t('el documento (doc) debe ser: %s', implode(', ', array_keys(DOCUMENTOS))));
            if (isset($m['escalon']) && !isset(ESCALONES[$m['escalon']])) throw new RuntimeException(t('la clase de texto (escalon) debe ser: %s', implode(', ', array_keys(ESCALONES))));
            if (isset($m['origen']) && !isset(ORIGENES[$m['origen']])) throw new RuntimeException(t('el origen debe ser: %s', implode(', ', array_keys(ORIGENES))));
            $ids[] = en_transaccion(fn() => importar_lectura(trim($b), $espacio, 'borrador'));
        } catch (RuntimeException $e) {
            if ($e instanceof PDOException) { error_log($e->getMessage()); $msj = t('no se pudo guardar; revise que ningún dato sea demasiado largo'); } else $msj = $e->getMessage();
            $err[] = '«' . mb_substr(($r['meta']['titulo'] ?? '') ?: t('Texto %d', $k + 1), 0, 60) . '»: ' . $msj;
        }
    }
    return [$ids, $err];
}

/** Ejercicios sueltos: «categoria: Nombre» y preguntas con [habilidad|tipo|nivel]. */
function importar_practicas(string $s, ?int $espacio): int {
    $n = 0;
    foreach (preg_split('/^########\s*$/m', a_utf8($s)) as $b) {
        if (!preg_match('/^\s*categoria:\s*(.+)$/mu', $b, $m)) { if (trim($b) === '') continue; throw new RuntimeException(t('El archivo debe empezar con una línea «categoria: nombre».')); }
        $cat = valor('SELECT id FROM categorias WHERE nombre=? AND (espacio_id IS NULL OR espacio_id <=> ?) ORDER BY espacio_id DESC LIMIT 1', [trim($m[1]), $espacio])
            ?: insertar('categorias', ['nombre' => mb_substr(trim($m[1]), 0, 80), 'espacio_id' => $espacio]);
        foreach (interpretar_preguntas(trim(preg_replace('/^\s*categoria:.*$/mu', '', $b, 1))) as $q) {
            insertar('ejercicios', ['uso' => 'practica', 'categoria_id' => $cat, 'espacio_id' => $espacio, 'orden' => $n] + $q + ['nivel' => 'A1']); $n++;
        }
    }
    return $n;
}
function exportar_practicas(?int $categoria = null): string {
    $r = [];
    foreach (filas('SELECT id,nombre FROM categorias c WHERE ' . mi_espacio('c') . ($categoria ? ' AND id=?' : '') . ' ORDER BY nombre', $categoria ? [$categoria] : []) as $c) {
        $q = filas("SELECT * FROM ejercicios j WHERE uso='practica' AND activo=1 AND categoria_id=? AND " . mi_espacio('j') . ' ORDER BY nivel,orden,id', [$c['id']]);
        if ($q) $r[] = 'categoria: ' . una_linea($c['nombre']) . "\n\n" . implode("\n\n", array_map(fn($f) => pregunta_a_texto(leer_ejercicio($f), true), $q));
    }
    return implode(CORTE, $r) . "\n";
}

// ---------- CSV ----------
/** Excel en español suele guardar en Windows-1252; se convierte a UTF-8. */
function a_utf8(string $s): string {
    if (str_starts_with($s, "\xEF\xBB\xBF")) $s = substr($s, 3);
    return str_replace(["\r\n", "\r"], "\n", mb_check_encoding($s, 'UTF-8') ? $s : mb_convert_encoding($s, 'UTF-8', 'Windows-1252'));
}
/** Devuelve las filas como arreglos asociativos; reconoce coma, punto y coma o tabulación. */
function leer_csv(string $s, array $obligatorias): array {
    $s = a_utf8($s); $linea1 = strtok($s, "\n") ?: '';
    $sep = ';'; $max = 0; foreach ([';', ',', "\t"] as $x) if (($n = substr_count($linea1, $x)) > $max) { $max = $n; $sep = $x; }
    $f = fopen('php://temp', 'r+'); fwrite($f, $s); rewind($f);
    $limpio = fn($x) => trim(strtr(mb_strtolower((string) $x), ['é' => 'e', 'í' => 'i', 'ó' => 'o', 'á' => 'a', 'ú' => 'u', 'ñ' => 'n', ' ' => '_']));
    $cab = array_map($limpio, fgetcsv($f, null, $sep, '"', '') ?: []);
    foreach ($obligatorias as $o) if (!in_array($o, $cab, true)) throw new RuntimeException(t('Falta la columna «%s» en la primera fila.', $o));
    $r = []; $n = 1;
    while (($c = fgetcsv($f, null, $sep, '"', '')) !== false) {
        $n++; if ($c === [null] || implode('', $c) === '') continue;
        $r[$n] = array_combine($cab, array_map(fn($x) => preg_replace("/^'(?=[=+\-@])/", '', trim((string) $x)), array_slice(array_pad($c, count($cab), ''), 0, count($cab))));
        if (count($r) > 5000) throw new RuntimeException(t('El archivo supera las 5000 filas. Divídalo en partes.'));
    }
    return $r;
}
/** Con punto y coma y marca BOM, Excel en español lo abre bien. El apóstrofo evita que una celda se ejecute como fórmula. */
function escribir_csv(array $columnas, iterable $filas): string {
    $f = fopen('php://temp', 'r+'); fwrite($f, "\xEF\xBB\xBF"); fputcsv($f, $columnas, ';', '"', '');
    foreach ($filas as $x) fputcsv($f, array_map(fn($c) => preg_match('/^[=+\-@]/', (string) ($x[$c] ?? '')) ? "'" . $x[$c] : ($x[$c] ?? ''), $columnas), ';', '"', '');
    rewind($f); return stream_get_contents($f);
}

function exportar_vocabulario(string $tipo = ''): string {
    $r = [];
    foreach (filas('SELECT * FROM entradas n WHERE activo=1 AND ' . mi_espacio('n') . ($tipo ? ' AND tipo=?' : '') . ' ORDER BY termino', $tipo ? [$tipo] : []) as $n) {
        $n = completar_entrada($n); $n['formas'] = implode(', ', json_decode($n['formas'], true) ?: []);
        foreach ($n['acepciones'] as $a) foreach ($a['ejemplos'] ?: [['ingles' => '', 'espanol' => '']] as $j)
            $r[] = ['significado' => $a['significado'], 'contexto' => $a['contexto'], 'ejemplo_ingles' => $j['ingles'], 'ejemplo_espanol' => $j['espanol']] + $n;
    }
    return escribir_csv(COLUMNAS_VOCABULARIO, $r);
}
/** Una fila por significado o ejemplo. Lo que ya existe se completa, no se reemplaza. Devuelve [nuevas, completadas, sin cambios, errores]. */
function importar_vocabulario_csv(string $s, ?int $espacio): array {
    $nuevas = $compl = $igual = 0; $err = []; $grupos = [];
    foreach (leer_csv($s, ['termino', 'significado']) as $n => $f) {
        if ($f['termino'] === '' || $f['significado'] === '') { $err[] = t('Fila %d: falta el término o el significado.', $n); continue; }
        if (mb_strlen($f['termino']) > 80) { $err[] = t('Fila %d: el término es demasiado largo.', $n); continue; }
        $grupos[mb_strtolower($f['termino'])][$n] = $f + array_fill_keys(COLUMNAS_VOCABULARIO, '');
    }
    foreach ($grupos as $term => $fs) {
        $que = en_transaccion(function () use ($term, $fs, $espacio) {
            $f = reset($fs); $cambio = false; $c = fn($k, $max) => mb_substr($f[$k], 0, $max);
            $id = valor('SELECT id FROM entradas WHERE termino=? AND activo=1 AND espacio_id <=> ?', [$term, $espacio]); $nueva = !$id;
            if ($nueva) $id = insertar('entradas', ['espacio_id' => $espacio, 'termino' => $term, 'tipo' => in_array($f['tipo'], ['palabra', 'phrasal', 'expresion', 'conector'], true) ? $f['tipo'] : 'palabra',
                'clase' => $c('clase', 40), 'nivel' => in_array(rtrim($f['nivel'], '+'), NIVELES, true) ? rtrim($f['nivel'], '+') : 'A1', 'ipa' => mb_substr(trim($f['ipa'], '/ '), 0, 100),
                'formas' => json_encode(array_values(array_filter(array_map('trim', explode(',', $c('formas', 500))))), JSON_UNESCAPED_UNICODE), 'sinonimos' => $c('sinonimos', 255), 'antonimos' => $c('antonimos', 255),
                'nota' => $c('nota', 2000), 'uso' => in_array($f['uso'], ['S', 'I', 'N'], true) ? $f['uso'] : '', 'estructura' => $c('estructura', 200), 'academica' => isset(CATEGORIAS_ACAD[$f['academica']]) ? $f['academica'] : '', 'funcion' => $c('funcion', 255)]);
            foreach ($fs as $x) {
                $sig = mb_substr($x['significado'], 0, 255);
                $a = valor('SELECT id FROM acepciones WHERE entrada_id=? AND significado=?', [$id, $sig]);
                if (!$a) { $a = insertar('acepciones', ['entrada_id' => $id, 'significado' => $sig, 'contexto' => mb_substr($x['contexto'], 0, 255), 'orden' => 1 + (int) valor('SELECT COALESCE(MAX(orden),-1) FROM acepciones WHERE entrada_id=?', [$id])]); $cambio = true; }
                $en = mb_substr($x['ejemplo_ingles'], 0, 400);
                if ($en !== '' && !valor('SELECT id FROM ejemplos WHERE acepcion_id=? AND ingles=?', [$a, $en])) { insertar('ejemplos', ['acepcion_id' => $a, 'ingles' => $en, 'espanol' => mb_substr($x['ejemplo_espanol'], 0, 400)]); $cambio = true; }
            }
            return $nueva ? 'n' : ($cambio ? 'c' : 'i');
        });
        if ($que === 'n') $nuevas++; elseif ($que === 'c') $compl++; else $igual++;
    }
    return [$nuevas, $compl, $igual, $err];
}

function exportar_personal(int $coleccion = 0): string {
    return escribir_csv(COLUMNAS_PERSONAL, filas('SELECT d.termino,d.significado,d.estado,d.nota,(SELECT GROUP_CONCAT(k.nombre ORDER BY k.nombre SEPARATOR \' / \') FROM coleccion_palabras c JOIN colecciones k ON k.id=c.coleccion_id WHERE c.palabra_id=d.id) AS colecciones
        FROM diccionario_personal d WHERE d.usuario_id=?' . ($coleccion ? ' AND EXISTS (SELECT 1 FROM coleccion_palabras c WHERE c.palabra_id=d.id AND c.coleccion_id=?)' : '') . ' ORDER BY d.termino', $coleccion ? [yo()['id'], $coleccion] : [yo()['id']]));
}
function importar_personal(string $s): array {
    $n = $ya = 0; $err = []; $u = yo()['id'];
    foreach (leer_csv($s, ['termino', 'significado']) as $k => $f) {
        $t = mb_strtolower($f['termino']);
        if ($t === '' || $f['significado'] === '' || mb_strlen($t) > 80) { $err[] = t('Fila %d: falta el término o el significado.', $k); continue; }
        $id = valor('SELECT id FROM diccionario_personal WHERE usuario_id=? AND termino=?', [$u, $t]);
        if ($id) $ya++;
        else {
            $b = buscar_entrada($t);
            $id = insertar('diccionario_personal', ['usuario_id' => $u, 'termino' => $t, 'significado' => mb_substr($f['significado'], 0, 255), 'nota' => mb_substr($f['nota'] ?? '', 0, 400),
                'entrada_id' => $b && $b['termino'] === $t ? $b['id'] : null, 'estado' => ($f['estado'] ?? '') === 'conocida' ? 'conocida' : 'nueva']); $n++;
        }
        foreach (array_filter(array_map('trim', explode(' / ', $f['colecciones'] ?? ''))) as $c) {
            consulta('INSERT IGNORE INTO colecciones (usuario_id,nombre) VALUES (?,?)', [$u, mb_substr($c, 0, 80)]);
            consulta('INSERT IGNORE INTO coleccion_palabras SELECT id,? FROM colecciones WHERE usuario_id=? AND nombre=?', [$id, $u, mb_substr($c, 0, 80)]);
        }
    }
    return [$n, $ya, $err];
}

/** Contenido de un archivo subido, con límite de tamaño y mensajes claros. */
function archivo_subido(string $campo, int $max = 5_000_000): string {
    $f = $_FILES[$campo] ?? null;
    if (!$f || !is_string($f['tmp_name']) || $f['error'] === UPLOAD_ERR_NO_FILE) throw new RuntimeException(t('Elija un archivo.'));
    if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['size'] > $max) throw new RuntimeException(t('El archivo es demasiado grande.'));
    if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) throw new RuntimeException(t('El archivo no llegó completo. Intente otra vez.'));
    return file_get_contents($f['tmp_name']);
}
function descargar(string $contenido, string $nombre, string $tipo): never {
    header("Content-Type: $tipo"); header('Content-Disposition: attachment; filename="' . $nombre . '"'); header('Content-Length: ' . strlen($contenido));
    echo $contenido; exit;
}
