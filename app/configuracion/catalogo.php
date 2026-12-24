<?php
// Catálogo de opciones. Agregar una línea aquí crea la opción en el panel;
// después se lee en cualquier parte con config('clave').
// clave => [grupo, etiqueta, ayuda, tipo, valores, valor inicial]
return [
 'nivel_lectura'     => ['Nivel', 'Nivel de lectura', 'Define qué lecturas se recomiendan.', 'nivel', null, 'A2'],
 'nivel_vocabulario' => ['Nivel', 'Nivel de vocabulario', 'En los textos se resaltan las palabras clave de este nivel en adelante.', 'nivel', null, 'A1'],
 'dificultad'        => ['Nivel', 'Dificultad de las preguntas', 'Qué preguntas aparecen primero cuando hay más de las necesarias.', 'una', ['basica' => 'Básica', 'mixta' => 'Mixta', 'exigente' => 'Exigente'], 'mixta'],
 'ajuste'            => ['Nivel', 'Ajustar el nivel automáticamente', 'Sube o baja medio nivel según las tres últimas lecturas de ese nivel.', 'si_no', null, true],
 'margen'            => ['Lecturas', 'Lecturas que se recomiendan', '', 'una', ['exacto' => 'Solo de mi nivel', 'cercano' => 'De mi nivel y los vecinos', 'todos' => 'De todos los niveles'], 'cercano'],
 'extension'         => ['Lecturas', 'Extensión de los textos', '', 'una', ['corta' => 'Hasta 150 palabras', 'media' => 'Hasta 250 palabras', 'libre' => 'Cualquiera'], 'libre'],
 'origenes'          => ['Lecturas', 'Procedencia de los textos', 'Si no marca ninguna, se incluyen todas. Los clásicos se recomiendan primero.', 'varias', 'origenes', []],
 'temas'             => ['Lecturas', 'Temas que me interesan', 'Si no marca ninguno, se incluyen todos.', 'varias', 'temas', []],
 'preguntas'         => ['Preguntas', 'Preguntas por lectura', '', 'numero', ['min' => 1, 'max' => 15], 6],
 'habilidades'       => ['Preguntas', 'Tipos de comprensión', 'Si no marca ninguno, se incluyen todos.', 'varias', 'habilidades', []],
 'ejercicios'        => ['Preguntas', 'Formas de responder', 'Si no marca ninguna, se incluyen todas.', 'varias', 'ejercicios', []],
 'explicaciones'     => ['Preguntas', 'Cuándo ver las respuestas', '', 'una', ['momento' => 'Después de cada pregunta', 'final' => 'Al terminar'], 'momento'],
 'repaso_cantidad'   => ['Repaso', 'Palabras por sesión de repaso', '', 'numero', ['min' => 4, 'max' => 50], 12],
 'repaso_nuevas'     => ['Repaso', 'Porcentaje de palabras nuevas', 'El resto son palabras que ya empezó a repasar. Con 0 no entra ninguna nueva.', 'numero', ['min' => 0, 'max' => 100], 30],
 'repaso_intervalos' => ['Repaso', 'Días entre repasos', 'Números en orden creciente. Al superar el último, la palabra pasa a «Conocida».', 'lista', ['min' => 1, 'max' => 365], [1, 3, 7, 16, 35]],
 'repaso_fallo'      => ['Repaso', 'Cuando fallo una palabra', '', 'una', ['reiniciar' => 'Empieza otra vez', 'retroceder' => 'Retrocede dos repasos'], 'reiniciar'],
 'repaso_modalidades'=> ['Repaso', 'Ejercicios de repaso', 'Si no marca ninguno, se combinan todos. En las cuentas de niños solo aparecen los sencillos.', 'varias', 'modalidades', []],
 'traduccion'        => ['Ayudas', 'Traducción de los textos', '', 'una', ['demanda' => 'Cuando la pida', 'siempre' => 'Siempre visible', 'nunca' => 'No disponible'], 'demanda'],
 'ipa'               => ['Ayudas', 'Mostrar la pronunciación (IPA)', '', 'si_no', null, true],
 'guardar_auto'      => ['Ayudas', 'Guardar cada palabra que consulto', 'Va al diccionario personal sin pulsar «Guardar».', 'si_no', null, false],
 'acento'            => ['Ayudas', 'Acento de la voz', '', 'una', ['en-US' => 'Americano', 'en-GB' => 'Británico'], 'en-US'],
 'velocidad'         => ['Ayudas', 'Velocidad de la voz', '', 'una', ['lenta' => 'Lenta', 'normal' => 'Normal'], 'normal'],
 'fuente'            => ['Letra', 'Letra de los textos', '', 'una', ['auto' => 'Recomendada para la edad', 'literata' => 'Literata: libro digital', 'garamond' => 'EB Garamond: libro clásico', 'source' => 'Source Sans: moderna, sin remates', 'atkinson' => 'Atkinson Hyperlegible: letras fáciles de distinguir', 'andika' => 'Andika: para quienes aprenden a leer'], 'auto'],
 'fuente_app'        => ['Letra', 'Letra de la aplicación', 'Menús, botones y explicaciones.', 'una', ['andika' => 'Andika', 'source' => 'Source Sans', 'atkinson' => 'Atkinson Hyperlegible'], 'andika'],
 'letra'             => ['Letra', 'Tamaño de la letra al leer', '', 'una', ['normal' => 'Normal', 'grande' => 'Grande', 'enorme' => 'Muy grande'], 'normal'],
];
