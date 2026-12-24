<?php
/** El administrador puede ver el progreso de cualquier persona de su espacio. */
function ruta_progreso() {
    $id = numero('persona') ?: (int) yo()['id'];
    if ($id !== (int) yo()['id'] && !puede('admin')) no_existe();
    $u = $id === (int) yo()['id'] ? yo() : (fila('SELECT * FROM usuarios WHERE id=? AND espacio_id=?', [$id, yo()['espacio_id']]) ?? no_existe());
    // Semanas de lunes a domingo; se completan con cero las que no tuvieron actividad.
    $sem = []; $lunes = new DateTimeImmutable('monday this week');
    for ($i = 7; $i >= 0; $i--) $sem[$lunes->modify("-$i week")->format('Y-m-d')] = 0;
    $desde = array_key_first($sem);
    foreach (filas('SELECT DATE(terminada) dia, segundos FROM lecturas WHERE usuario_id=? AND terminada>=? UNION ALL SELECT DATE(iniciada), segundos FROM sesiones_repaso WHERE usuario_id=? AND iniciada>=?', [$id, $desde, $id, $desde]) as $f) {
        $k = (new DateTimeImmutable($f['dia']))->modify('monday this week')->format('Y-m-d');
        if (isset($sem[$k])) $sem[$k] += $f['segundos'];
    }
    $hab = filas('SELECT r.habilidad, COUNT(*) n, SUM(r.correcta) b FROM respuestas r JOIN lecturas l ON l.id=r.lectura_id AND l.clase=\'lectura\' WHERE r.usuario_id=? GROUP BY r.habilidad ORDER BY SUM(r.correcta)/COUNT(*)', [$id]);
    $cat = filas('SELECT c.nombre, COUNT(*) n, SUM(r.correcta) b FROM respuestas r JOIN ejercicios j ON j.id=r.ejercicio_id JOIN categorias c ON c.id=j.categoria_id WHERE r.usuario_id=? GROUP BY c.id,c.nombre ORDER BY SUM(r.correcta)/COUNT(*)', [$id]);
    vista('progreso', ['titulo' => t('Progreso'), 'u' => $u, 'ajena' => $id !== (int) yo()['id'], 'sem' => $sem, 'hab' => $hab, 'cat' => $cat, 'acad' => filas('SELECT r.habilidad, COUNT(*) n, SUM(r.correcta) b FROM respuestas r JOIN lecturas l ON l.id=r.lectura_id AND l.clase=\'academica\' WHERE r.usuario_id=? GROUP BY r.habilidad ORDER BY SUM(r.correcta)/COUNT(*)', [$id]), 'nacad' => (int) valor('SELECT COUNT(*) FROM lecturas WHERE usuario_id=? AND clase=\'academica\' AND terminada IS NOT NULL', [$id]),
        'palabras' => array_column(filas('SELECT estado,COUNT(*) n FROM diccionario_personal WHERE usuario_id=? GROUP BY estado', [$id]), 'n', 'estado'),
        'phrasal' => fila("SELECT SUM(d.estado='conocida') AS dominados, COUNT(*) AS guardados FROM diccionario_personal d JOIN entradas n ON n.id=d.entrada_id WHERE d.usuario_id=? AND n.tipo='phrasal'", [$id]),
        'lect' => fila('SELECT COUNT(*) n, SUM(aciertos) b, SUM(total) t FROM lecturas WHERE clase=\'lectura\' AND usuario_id=? AND terminada IS NOT NULL', [$id]),
        'rep' => fila('SELECT COUNT(*) n, SUM(correcta) b FROM repasos WHERE usuario_id=?', [$id]),
        'seg' => (int) valor('SELECT (SELECT COALESCE(SUM(segundos),0) FROM lecturas WHERE usuario_id=?)+(SELECT COALESCE(SUM(segundos),0) FROM sesiones_repaso WHERE usuario_id=?)', [$id, $id]),
        'niveles' => filas('SELECT nivel,creado FROM historial_nivel WHERE usuario_id=? ORDER BY id DESC LIMIT 12', [$id]),
        'nivel' => valores_perfil((int) $u['perfil_id'])['nivel_lectura'],
        'falladas' => filas('SELECT id,termino,significado,fallos FROM diccionario_personal WHERE usuario_id=? AND fallos>0 ORDER BY fallos DESC,termino LIMIT 10', [$id]),
        'mal' => filas('SELECT r.enunciado,r.solucion,r.explicacion,l.titulo,l.texto_id,r.creado FROM respuestas r JOIN lecturas l ON l.id=r.lectura_id WHERE r.usuario_id=? AND r.correcta=0 AND l.terminada IS NOT NULL ORDER BY r.id DESC LIMIT 10', [$id])]);
}
