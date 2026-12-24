<h1><?= te('Diccionario personal') ?></h1>
<form class="filtros" method="get"><input type="hidden" name="r" value="diccionario">
  <div><label for="q"><?= te('Buscar') ?></label><input type="search" id="q" name="q" value="<?= e($f['q']) ?>"></div>
  <div><label for="estado"><?= te('Estado') ?></label><?= selector('estado', ['' => 'Todas'] + ESTADOS, $f['estado']) ?></div>
  <?php if ($colecciones): ?><div><label for="coleccion"><?= te('Colección') ?></label><?= selector('coleccion', ['0' => 'Todas'] + $colecciones, (string) $f['coleccion']) ?></div><?php endif ?>
  <button><?= te('Filtrar') ?></button></form>
<?php if ($lista): ?><p><?= te('Palabras: %d', count($lista)) ?></p>
<ul class="palabras"><?php foreach ($lista as $d): ?><li>
  <?= boton_voz($d['termino']) ?><div><a lang="<?= LENGUA ?>" href="<?= url('mi_palabra', ['id' => $d['id']]) ?>"><?= e($d['termino']) ?></a><?php if ($d['ipa'] && config('ipa')): ?> <span class="ipa">/<?= e($d['ipa']) ?>/</span><?php endif ?><br><span lang="es" class="es"><?= e($d['significado']) ?></span><?php if ($d['proximo'] && $d['estado'] !== 'conocida'): ?><small><?= $d['proximo'] <= date('Y-m-d') ? te('Toca repasarla hoy') : te('Próximo repaso: %s', date('d/m/Y', strtotime($d['proximo']))) ?></small><?php endif ?></div>
  <?= str_replace(' id="estado_p"', '', selector('estado_p', ESTADOS, $d['estado'], 'data-estado="' . (int) $d['id'] . '" class="' . e($d['estado']) . '" aria-label="' . te('Estado') . '"')) ?></li><?php endforeach ?></ul>
<?php elseif ($f['q'] || $f['estado'] || $f['coleccion']): ?><p><?= te('Ninguna palabra coincide.') ?> <a href="<?= url('diccionario') ?>"><?= te('Quitar los filtros') ?></a></p>
<?php else: ?><p><?= te('Aquí se reunirán las palabras que guarde al leer.') ?> <a href="<?= url('lecturas') ?>"><?= te('Elegir una lectura') ?></a></p><?php endif ?>
<?php if ($f['coleccion'] && isset($colecciones[$f['coleccion']])): ?><form method="post" action="<?= url('coleccion') ?>" data-confirmar="<?= te('¿Borrar esta colección?') ?>"><?= campo_ficha() ?><input type="hidden" name="id" value="<?= (int) $f['coleccion'] ?>"><button class="texto"><?= te('Borrar la colección «%s»', $colecciones[$f['coleccion']]) ?></button></form><?php endif ?>
<h2><?= te('Agregar una palabra') ?></h2>
<form class="filtros" method="post" action="<?= url('palabra_guardar') ?>"><?= campo_ficha() ?>
  <div><label for="termino"><?= te('En inglés') ?></label><input id="termino" name="termino" lang="<?= LENGUA ?>" maxlength="80" autocapitalize="none" required></div>
  <div><label for="significado"><?= te('Significado en español') ?></label><input id="significado" name="significado" maxlength="255" required></div>
  <button><?= te('Guardar') ?></button></form>
<?php if (!es_nino()): ?><details><summary><?= te('Importar o exportar mi diccionario') ?></summary>
<p><a class="boton" href="<?= url('personal_exportar', $f['coleccion'] ? ['coleccion' => $f['coleccion']] : []) ?>"><?= $f['coleccion'] ? te('Descargar esta colección') : te('Descargar mi diccionario') ?></a></p>
<form method="post" enctype="multipart/form-data" class="filtros" action="<?= url('personal_importar') ?>"><?= campo_ficha() ?><div><label for="archivo"><?= te('Archivo CSV') ?></label><input type="file" id="archivo" name="archivo" accept=".csv,text/csv" required></div><button><?= te('Importar') ?></button></form>
<p><small><?= te('La primera fila debe tener las columnas termino y significado; estado, nota y colecciones son opcionales. Se abre y se guarda con Excel.') ?></small></p></details><?php endif ?>
