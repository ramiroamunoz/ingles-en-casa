<?php $en = parrafos($x['cuerpo']); $es = parrafos($x['traduccion']); $d = explode("\n", $x['dibujos']); ?>
<div class="lector cuento" data-texto="<?= (int) $x['id'] ?>">
<h1 lang="<?= LENGUA ?>"><?= e($x['titulo']) ?></h1>
<p class="autor"><?= $x['autor'] !== '' ? te('Adaptado de %s', $x['autor']) : '' ?></p>
<div class="hojas"><?php foreach ($en as $i => $p): ?>
<section class="hoja">
  <?= dibujo($d[$i] ?? '') ?>
  <p class="oracion" lang="<?= LENGUA ?>"><?= pintar_parrafo($p, $entradas) ?></p>
  <?= boton_voz($p, t('Escuchar')) ?>
  <?php if (isset($es[$i]) && config('traduccion') !== 'nunca'): ?><details class="traduccion"<?= config('traduccion') === 'siempre' ? ' open' : '' ?>><summary><?= te('¿Qué significa?') ?></summary><p lang="es"><?= e($es[$i]) ?></p></details><?php endif ?>
</section><?php endforeach ?></div>
<p class="pasar" hidden><button type="button" data-anterior><?= te('Atrás') ?></button> <span data-pagina></span> <button type="button" class="principal" data-siguiente data-fin="<?= te('Ir a las preguntas') ?>"><?= te('Siguiente') ?></button></p>
<?php require RAIZ . '/vistas/_glosa.php' ?>
<?php require RAIZ . '/vistas/_preguntas.php' ?>
</div>
