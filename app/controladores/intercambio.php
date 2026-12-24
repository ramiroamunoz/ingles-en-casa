<?php
function intercambio_exigir_adulto(): void { if (es_nino()) no_existe(); }
function resumen_errores(array $e): void { if ($e) aviso(implode(' ', array_slice($e, 0, 8)) . (count($e) > 8 ? ' ' . t('Y %d más.', count($e) - 8) : ''), 'mal'); }

function ruta_personal_exportar() { intercambio_exigir_adulto(); descargar(exportar_personal(numero('coleccion')), 'mi-diccionario.csv', 'text/csv; charset=utf-8'); }
function ruta_personal_importar() {
    intercambio_exigir_adulto();
    try { [$n, $ya, $err] = importar_personal(archivo_subido('archivo')); aviso(t('Palabras agregadas: %d. Ya estaban en su diccionario: %d.', $n, $ya)); resumen_errores($err); }
    catch (RuntimeException $e) { if ($e instanceof PDOException) throw $e; aviso($e->getMessage(), 'mal'); }
    ir('diccionario');
}

function ruta_intercambio() { vista('intercambio', ['titulo' => t('Importar y exportar')]); }
function ruta_exportar() {
    $q = opcion('que', ['texto', 'textos', 'vocabulario', 'ejercicios'], 'vocabulario');
    if ($q === 'texto') { $x = fila('SELECT x.* FROM textos x WHERE x.id=? AND ' . mi_texto('x'), [numero('id')]) ?? no_existe();
        descargar(exportar_lectura((int) $x['id']), trim(preg_replace('/[^a-z0-9]+/', '-', strtolower(iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $x['titulo']) ?: 'texto')), '-') . '.txt', 'text/plain; charset=utf-8'); }
    if ($q === 'textos') descargar(implode(CORTE, array_map(fn($i) => trim(exportar_lectura((int) $i)), columna("SELECT id FROM textos x WHERE estado<>'archivado' AND propietario_id IS NULL AND " . mi_espacio('x') . ' ORDER BY nivel,titulo'))) . "\n", 'lecturas.txt', 'text/plain; charset=utf-8');
    if ($q === 'ejercicios') descargar(exportar_practicas(numero('categoria') ?: null), 'ejercicios.txt', 'text/plain; charset=utf-8');
    descargar(exportar_vocabulario(opcion('tipo', ['palabra', 'phrasal', 'expresion', 'conector'], '')), 'vocabulario.csv', 'text/csv; charset=utf-8');
}
function ruta_importar() {
    $esp = (int) yo()['espacio_id'] === 1 ? null : (int) yo()['espacio_id'];
    try {
        $s = archivo_subido('archivo');
        switch (opcion('que', ['textos', 'vocabulario', 'ejercicios'], 'textos')) {
            case 'textos': [$ids, $err] = importar_lecturas_archivo($s, $esp); if ($ids) aviso(t('Textos importados como borrador: %d.', count($ids))); resumen_errores($err); if ($ids) ir('contenidos', ['estado' => 'borrador']); break;
            case 'vocabulario': [$n, $c, $i, $err] = importar_vocabulario_csv($s, $esp); aviso(t('Palabras nuevas: %d. Completadas: %d. Sin cambios: %d.', $n, $c, $i)); resumen_errores($err); break;
            case 'ejercicios': $n = en_transaccion(fn() => importar_practicas($s, $esp)); aviso(t('Ejercicios importados: %d.', $n)); break;
        }
    } catch (RuntimeException $e) { if ($e instanceof PDOException) { error_log($e->getMessage()); aviso(t('No se pudo guardar el archivo. Revise que ningún dato sea demasiado largo.'), 'mal'); } else aviso($e->getMessage(), 'mal'); }
    ir('intercambio');
}
