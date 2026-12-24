<?php
// Acceso a la base de datos. Todas las consultas usan parámetros.

function bd(?PDO $nueva = null): PDO {
    static $pdo = null;
    if ($nueva) $pdo = $nueva;
    if (!$pdo) {
        $c = require RAIZ . '/config.php';
        $pdo = conectar($c['servidor'], $c['base'], $c['usuario'], $c['clave']);
    }
    return $pdo;
}

function conectar(string $servidor, string $base, string $usuario, string $clave): PDO {
    $pdo = new PDO("mysql:host=$servidor;dbname=$base;charset=utf8mb4", $usuario, $clave, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $pdo->exec("SET time_zone = '" . date('P') . "'");
    return $pdo;
}

function consulta(string $sql, array $p = []): PDOStatement {
    $s = bd()->prepare($sql);
    $s->execute($p);
    return $s;
}
function filas(string $sql, array $p = []): array { return consulta($sql, $p)->fetchAll(); }
function fila(string $sql, array $p = []): ?array { return consulta($sql, $p)->fetch() ?: null; }
function valor(string $sql, array $p = []) { return consulta($sql, $p)->fetchColumn(); }
function columna(string $sql, array $p = []): array { return consulta($sql, $p)->fetchAll(PDO::FETCH_COLUMN); }

/** Los nombres de tabla y de campo vienen siempre del código, nunca del navegador. */
function insertar(string $tabla, array $d): int {
    $campos = implode(',', array_keys($d));
    $marcas = implode(',', array_fill(0, count($d), '?'));
    consulta("INSERT INTO $tabla ($campos) VALUES ($marcas)", array_values($d));
    return (int) bd()->lastInsertId();
}
function actualizar(string $tabla, array $d, int $id): void {
    $pares = implode(',', array_map(fn($c) => "$c=?", array_keys($d)));
    consulta("UPDATE $tabla SET $pares WHERE id=?", [...array_values($d), $id]);
}

function en_transaccion(callable $f) {
    bd()->beginTransaction();
    try { $r = $f(); bd()->commit(); return $r; }
    catch (Throwable $e) { if (bd()->inTransaction()) bd()->rollBack(); throw $e; }
}

/** Ejecuta un archivo de datos/sql. Las sentencias se separan con una línea «--;». */
function ejecutar_sql(string $archivo): void {
    foreach (preg_split('/^--;\s*$/m', file_get_contents($archivo)) as $s)
        if (trim($s) !== '') {
            try { bd()->exec($s); }
            // 1060: la columna ya existe. Permite repetir una actualización que se interrumpió.
            catch (PDOException $e) { if (($e->errorInfo[1] ?? 0) !== 1060) throw $e; }
        }
}
