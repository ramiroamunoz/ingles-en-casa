<?php
// Las copias contienen los datos de todos los espacios: solo las maneja el administrador del principal.
function exigir_principal(): void { if ((int) yo()['espacio_id'] !== 1) no_existe(); }
function ruta_copias() { exigir_principal(); vista('copias', ['titulo' => t('Copias de seguridad'), 'lista' => lista_copias()]); }
function ruta_copia_crear() { exigir_principal(); set_time_limit(300); try { crear_copia('manual'); aviso(t('Copia creada. Descárguela y guárdela fuera del hosting.')); } catch (RuntimeException $e) { error_log($e->getMessage()); aviso(t('No se pudo crear la copia. El detalle está en datos/registro.log.'), 'mal'); } ir('copias'); }
function ruta_copia_bajar() {
    exigir_principal(); $f = ruta_copia(dato('archivo', 80));
    header('Content-Type: application/gzip'); header('Content-Disposition: attachment; filename="' . curso('archivo') . '_' . basename($f) . '"'); header('Content-Length: ' . filesize($f)); readfile($f); exit;
}
function ruta_copia_restaurar() {
    exigir_principal();
    if (!password_verify(is_string($_POST['clave'] ?? null) ? $_POST['clave'] : '', yo()['clave_hash'])) { aviso(t('La clave no es correcta. No se cambió nada.'), 'mal'); ir('copias'); }
    try {
        if (dato('archivo', 80) !== '') $f = ruta_copia(dato('archivo', 80));
        else { archivo_subido('subida', 60_000_000); $f = $_FILES['subida']['tmp_name']; }
        crear_copia('antes');
        $r = restaurar_copia($f);
        aviso(t('Se recuperaron los datos del %s. La situación anterior quedó guardada como copia «antes».', date('d/m/Y H:i', strtotime($r['fecha']))));
    } catch (Throwable $e) {
        error_log('Restaurar: ' . $e->getMessage());
        aviso($e instanceof RuntimeException && !$e instanceof PDOException ? $e->getMessage() : t('No se pudo restaurar. Sus datos siguen como estaban.'), 'mal');
    }
    ir('copias');
}
