<?php
// Actualizaciones. Al subir una versión nueva, la primera visita completa la base sin tocar cuentas ni progreso.
// Para una entrega futura: agregar datos/sql/006.sql, subir ESQUEMA a 6 y cambiar CONTENIDO.
const ESQUEMA = 5;
const CONTENIDO = '5.0';
/** Lecturas de la versión 1.0: van primero porque definen palabras que usan las demás. */
const LECTURAS_1_0 = ['a1_1_manana','a1_2_mercado','a2_1_bus','a2_2_vecina','b1_1_olvido','b1_2_luces','b2_1_gratis','b2_2_relevo',
    'c1_1_mapa','c1_2_entrevista','c2_1_error','c2_2_traductora','n1_milo','n2_lluvia','n3_barco','n4_manzanas'];

function marca_actual(): string { return ESQUEMA . '|' . CONTENIDO; }

function actualizar_si_hace_falta(): void {
    $marca = RAIZ . '/datos/instalado.txt';
    if (@file_get_contents($marca) === marca_actual()) return;
    // Un solo visitante actualiza; los demás esperan hasta 60 segundos.
    if (!valor("SELECT GET_LOCK('ingles_actualizar', 60)")) throw new RuntimeException('Otra actualización sigue en curso');
    try {
        $hecho = valor("SHOW TABLES LIKE 'ajustes'") ? (string) valor("SELECT valor FROM ajustes WHERE clave='version'") : '';
        if ($hecho !== marca_actual()) {
            set_time_limit(180);
            for ($i = max(2, 1 + (int) $hecho); $i <= ESQUEMA; $i++) ejecutar_sql(RAIZ . sprintf('/datos/sql/%03d.sql', $i));
            sincronizar_catalogo();
            // Una instalación 1.0 ya tiene sus lecturas, aunque se hayan editado o borrado.
            if ($hecho === '' && valor('SELECT COUNT(*) FROM usuarios'))
                foreach (LECTURAS_1_0 as $a) consulta('INSERT IGNORE INTO contenidos_instalados (archivo) VALUES (?)', [$a]);
            instalar_lecturas();
            instalar_fichas();
            instalar_practicas();
            instalar_academico();
            if ((int) $hecho < 3) completar_version_2();
            consulta("REPLACE INTO ajustes (clave,valor) VALUES ('version',?)", [marca_actual()]);
        }
    } finally { valor("SELECT RELEASE_LOCK('ingles_actualizar')"); }
    file_put_contents($marca, marca_actual());
}

/** Importa las lecturas de datos/lecturas que todavía no se instalaron. */
function instalar_lecturas(): void {
    $ya = columna('SELECT archivo FROM contenidos_instalados');
    $todas = array_map(fn($f) => basename($f, '.txt'), glob(datos_curso('lecturas/*.txt')));
    foreach (array_unique([...array_intersect(LECTURAS_1_0, $todas), ...$todas]) as $a) {
        if (in_array($a, $ya, true)) continue;
        en_transaccion(function () use ($a) {
            importar_lectura(file_get_contents(datos_curso("lecturas/$a.txt")), null);
            insertar('contenidos_instalados', ['archivo' => $a]);
        });
    }
}

/** Importa los archivos de datos/fichas pendientes. El nombre antes del guion indica el módulo. */
function instalar_fichas(): void {
    $ya = columna('SELECT archivo FROM contenidos_instalados');
    foreach (glob(datos_curso('fichas/*.txt')) as $f) {
        $a = 'fichas/' . basename($f, '.txt');
        if (in_array($a, $ya, true)) continue;
        en_transaccion(function () use ($f, $a) {
            importar_fichas(file_get_contents($f), str_starts_with(basename($f), 'phrasal') ? 'phrasal' : 'expresion');
            insertar('contenidos_instalados', ['archivo' => $a]);
        });
    }
}

/** Ejercicios sueltos de datos/practicas, uno por categoría. */
function instalar_practicas(): void {
    $ya = columna('SELECT archivo FROM contenidos_instalados');
    foreach (glob(datos_curso('practicas/*.txt')) as $f) {
        $a = 'practicas/' . basename($f, '.txt');
        if (in_array($a, $ya, true)) continue;
        en_transaccion(function () use ($f, $a) { importar_practicas(file_get_contents($f), null); insertar('contenidos_instalados', ['archivo' => $a]); });
    }
}

/** Disciplinas, diccionario académico y lecturas de datos/academico. El diccionario va antes porque las lecturas se enlazan con él. */
function instalar_academico(): void {
    $ya = columna('SELECT archivo FROM contenidos_instalados');
    $una = function (string $a, callable $f) use ($ya) { if (!in_array($a, $ya, true)) en_transaccion(function () use ($a, $f) { $f(); insertar('contenidos_instalados', ['archivo' => $a]); }); };
    $una('academico/disciplinas', function () { foreach (DISCIPLINAS as $d) disciplina_id($d, null); });
    $una('academico/diccionario', fn() => importar_diccionario_academico(file_get_contents(datos_curso('academico/diccionario.txt')), null));
    foreach (glob(datos_curso('academico/lecturas/*.txt')) as $f) $una('academico/' . basename($f, '.txt'), fn() => importar_lectura(file_get_contents($f), null));
}

/** Portadas para las lecturas incluidas y punto de partida del historial de nivel. */
function completar_version_2(): void {
    if (curso('id') === 'en')
    foreach (PORTADA_DE as $archivo => $p) {
        $t = interpretar_lectura(file_get_contents(RAIZ . "/datos/lecturas/$archivo.txt"))['meta']['titulo'];
        consulta("UPDATE textos SET portada=? WHERE titulo=? AND espacio_id IS NULL AND portada=''", [$p, $t]);
    }
    if (!valor('SELECT COUNT(*) FROM historial_nivel'))
        consulta('INSERT INTO historial_nivel (usuario_id,nivel,creado) SELECT usuario_id,nivel,creado FROM diagnosticos ORDER BY id');
}
