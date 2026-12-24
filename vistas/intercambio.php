<h1><?= te('Importar y exportar') ?></h1>
<p><?= te('Lo más sencillo es exportar un ejemplo, modificarlo y volver a importarlo.') ?></p>
<?php foreach ([['textos', 'Lecturas', 'Texto simple (.txt) con el texto, la traducción, el vocabulario y las preguntas. Se importan como borrador para que las revise antes de publicarlas.', '.txt,text/plain'],
  ['vocabulario', 'Vocabulario, phrasal verbs y expresiones', 'Archivo CSV que se abre con Excel. Las columnas obligatorias son termino y significado. Lo que ya existe se completa, no se reemplaza.', '.csv,text/csv'],
  ['ejercicios', 'Ejercicios por categoría', 'Texto simple (.txt). Cada bloque empieza con «categoria: nombre»; si la categoría no existe, se crea. Importar dos veces el mismo archivo duplica los ejercicios.', '.txt,text/plain']] as [$k, $n, $d, $ac]): ?>
<section class="acepcion"><h2><?= te($n) ?></h2><p><?= te($d) ?></p><p><a class="boton" href="<?= url('exportar', ['que' => $k]) ?>"><?= te('Exportar todo') ?></a></p>
<form class="filtros" method="post" enctype="multipart/form-data" action="<?= url('importar') ?>"><?= campo_ficha() ?><input type="hidden" name="que" value="<?= $k ?>"><div><label for="f_<?= $k ?>"><?= te('Archivo para importar') ?></label><input type="file" id="f_<?= $k ?>" name="archivo" accept="<?= $ac ?>" required></div><button><?= te('Importar') ?></button></form></section><?php endforeach ?>
<details><summary><?= te('Formato de una lectura') ?></summary><pre class="formato">titulo: My Text
nivel: A2
grupo: adolescentes
tipo: relato
tema: Viajes
== EN
First paragraph.

Second paragraph.
== ES
Primer párrafo.

Segundo párrafo.
== VOCABULARIO
trip | trɪp | sustantivo | A2 | trips | viaje | A long trip. = Un viaje largo.
== PREGUNTAS
[literal|seleccion] What is it about?
A trip.
A house.
> Explicación en español.

[literal|vf] It is short.
true

[lexica|completar] A long ___.
trip</pre></details>
