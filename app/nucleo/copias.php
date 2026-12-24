<?php
// Copias de seguridad completas en un solo archivo comprimido.
const MARCA_COPIA = 'ingles-en-casa';
/** Los intentos de acceso no se copian: son temporales. */
const TABLAS_FUERA = ['intentos_acceso'];

function tablas_copia(): array { return array_values(array_diff(columna("SHOW FULL TABLES WHERE Table_type='BASE TABLE'"), TABLAS_FUERA)); }

/** Escribe la copia y devuelve su ruta. Cada línea del archivo es un JSON: así no se carga todo en memoria. */
function crear_copia(string $motivo): string {
    $ruta = RAIZ . '/datos/copias/' . date('Y-m-d_His') . "_$motivo.json.gz"; $tmp = "$ruta.parcial";
    if (!is_dir(dirname($ruta)) && !@mkdir(dirname($ruta), 0755)) throw new RuntimeException(t('No se puede escribir en la carpeta datos/copias.'));
    $g = @gzopen($tmp, 'wb6'); if (!$g) throw new RuntimeException(t('No se puede escribir en la carpeta datos/copias.'));
    bd()->beginTransaction(); // Una sola lectura coherente, aunque alguien esté estudiando.
    try {
        $tablas = tablas_copia(); $cuenta = [];
        foreach ($tablas as $t) $cuenta[$t] = (int) valor("SELECT COUNT(*) FROM `$t`");
        gzwrite($g, json_encode(['aplicacion' => MARCA_COPIA, 'curso' => curso('id'), 'esquema' => ESQUEMA, 'version' => VERSION, 'fecha' => date('c'), 'filas' => $cuenta]) . "\n");
        foreach ($tablas as $t) {
            $s = bd()->query("SELECT * FROM `$t`");
            while ($f = $s->fetch()) gzwrite($g, json_encode([$t, $f], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . "\n");
        }
        gzwrite($g, json_encode(['fin' => 1]) . "\n");
    } finally { bd()->rollBack(); gzclose($g); }
    rename($tmp, $ruta); @chmod($ruta, 0640);
    // Se conservan las ocho más recientes de cada clase.
    $v = glob(RAIZ . "/datos/copias/*_$motivo.json.gz"); rsort($v); foreach (array_slice($v, 8) as $x) @unlink($x);
    return $ruta;
}
function lista_copias(): array { $c = glob(RAIZ . '/datos/copias/*.json.gz') ?: []; rsort($c); return array_map(fn($f) => ['archivo' => basename($f), 'tamano' => filesize($f), 'fecha' => filemtime($f)], $c); }
function ruta_copia(string $n): string { return preg_match('/^[\d_\-]+_(manual|semanal|antes)\.json\.gz$/', $n) && is_file(RAIZ . "/datos/copias/$n") ? RAIZ . "/datos/copias/$n" : no_existe(); }

/** Copia semanal: se hace sola cuando el administrador entra y la última tiene más de siete días. */
function copia_semanal(): void {
    $u = max([0, ...array_column(lista_copias(), 'fecha')]);
    if ($u > time() - 7 * 86400) return;
    try { crear_copia('semanal'); } catch (Throwable $e) { error_log('Copia semanal: ' . $e->getMessage()); }
}

/** Reemplaza todos los datos por los de la copia. Si algo falla, no cambia nada. */
function restaurar_copia(string $archivo): array {
    $g = @gzopen($archivo, 'rb'); $cab = $g ? json_decode((string) gzgets($g, 200000), true) : null;
    if (!is_array($cab) || ($cab['aplicacion'] ?? '') !== MARCA_COPIA) throw new RuntimeException(t('El archivo no es una copia de esta aplicación.'));
    if (($cab['curso'] ?? 'en') !== curso('id')) throw new RuntimeException(t('La copia es de otro curso de idiomas y no se puede restaurar aquí.'));
    if ((int) $cab['esquema'] > ESQUEMA) throw new RuntimeException(t('La copia es de una versión más nueva. Actualice primero la aplicación.'));
    // Primero se comprueba completa: un archivo cortado no debe llegar a tocar la base.
    $fin = false; $n = 0; $cuenta = [];
    while (($l = gzgets($g)) !== false) { $d = json_decode($l, true); if (isset($d['fin'])) { $fin = true; break; } if (!is_array($d) || !is_string($d[0] ?? null) || !is_array($d[1] ?? null)) break; $cuenta[$d[0]] = ($cuenta[$d[0]] ?? 0) + 1; $n++; }
    if (!$fin || array_filter($cab['filas']) != $cuenta) throw new RuntimeException(t('La copia está incompleta o dañada.'));
    if (empty($cuenta['usuarios'])) throw new RuntimeException(t('La copia no contiene cuentas.'));
    $columnas = []; foreach (tablas_copia() as $t) $columnas[$t] = array_flip(columna("SHOW COLUMNS FROM `$t`"));
    set_time_limit(300);
    gzrewind($g); gzgets($g);
    bd()->exec('SET FOREIGN_KEY_CHECKS=0'); bd()->beginTransaction();
    try {
        foreach (array_keys($columnas) as $t) bd()->exec("DELETE FROM `$t`");
        $prep = [];
        while (($l = gzgets($g)) !== false) {
            $d = json_decode($l, true); if (isset($d['fin'])) break;
            [$t, $f] = $d; if (!isset($columnas[$t])) continue;
            $f = array_intersect_key($f, $columnas[$t]); $k = array_keys($f); $clave = $t . '|' . implode(',', $k);
            $prep[$clave] ??= bd()->prepare("INSERT INTO `$t` (`" . implode('`,`', $k) . '`) VALUES (' . implode(',', array_fill(0, count($k), '?')) . ')');
            $prep[$clave]->execute(array_values($f));
        }
        bd()->commit();
    } catch (Throwable $e) { if (bd()->inTransaction()) bd()->rollBack(); throw $e; }
    finally { bd()->exec('SET FOREIGN_KEY_CHECKS=1'); gzclose($g); }
    @unlink(RAIZ . '/datos/instalado.txt'); // Si la copia es antigua, la próxima visita la completa.
    return ['filas' => $n, 'fecha' => $cab['fecha']];
}
