<h1><?= te('Lecturas') ?></h1>
<form class="filtros" method="get"><input type="hidden" name="r" value="lecturas">
  <div><label for="q"><?= te('Título o autor') ?></label><input type="search" id="q" name="q" value="<?= e($f['q']) ?>"></div>
  <div><label for="nivel"><?= te('Nivel') ?></label><?= selector('nivel', ['' => 'Todos'] + array_combine($bn = array_values(array_filter(NIVELES, fn($n) => !str_contains($n, '+'))), $bn), $f['nivel']) ?></div>
  <div><label for="tema"><?= te('Tema') ?></label><?= selector('tema', ['0' => 'Todos'] + $temas, (string) $f['tema']) ?></div>
  <div><label for="origen"><?= te('Procedencia') ?></label><?= selector('origen', ['' => 'Todas'] + ORIGENES, $f['origen']) ?></div>
  <?php if (!es_nino()): ?><div><label for="grupo"><?= te('Para') ?></label><?= selector('grupo', ['' => 'Jóvenes y adultos'] + array_intersect_key(GRUPOS, array_flip(grupos_visibles())), $f['grupo']) ?></div><?php endif ?>
  <button><?= te('Filtrar') ?></button></form>
<?php if ($textos): ?><ul class="textos"><?php foreach ($textos as $x) require RAIZ . '/vistas/_fila_texto.php' ?></ul>
<?php else: ?><p><?= te('Ninguna lectura coincide.') ?> <a href="<?= url('lecturas') ?>"><?= te('Quitar los filtros') ?></a></p><?php endif ?>
