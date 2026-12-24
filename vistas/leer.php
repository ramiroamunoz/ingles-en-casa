<?php $en = parrafos($x['cuerpo']); $es = parrafos($x['traduccion']); $tr = config('traduccion'); ?>
<div class="lector" data-texto="<?= (int) $x['id'] ?>">
<article>
  <?= portada($x['portada']) ?>
  <h1 class="titulo-en" lang="<?= LENGUA ?>"><?= e($x['titulo']) ?></h1>
  <?php if ($x['autor'] !== ''): ?><p class="autor"><?= $x['origen'] === 'adaptado' ? te('Adaptado de %s', $x['autor']) : e($x['autor']) ?></p><?php endif ?>
  <p class="datos-texto"><span class="nivel"><?= e($x['nivel']) ?></span> <?= te(TIPOS_TEXTO[$x['tipo']] ?? '') ?>, <?= te('%d palabras.', $x['palabras']) ?>
  <?php if (puede_editar_contenido($x)): ?><a href="<?= url('texto', ['id' => $x['id']]) ?>"><?= te('Editar este texto') ?></a><?php endif ?></p>
  <?php require RAIZ . '/vistas/_tamano.php' ?>
  <p class="ayuda"><?= te('Toque una palabra para ver su significado. Las subrayadas son las palabras clave.') ?></p>
  <?php foreach ($en as $i => $p): ?>
  <div class="parrafo"><p lang="<?= LENGUA ?>"><?= pintar_parrafo($p, $entradas) ?></p>
    <div class="herramientas"><?= boton_voz($p, t('Escuchar')) ?>
    <?php if ($tr === 'demanda' && isset($es[$i])): ?><details class="traduccion"><summary><?= te('Traducir este párrafo') ?></summary><p lang="es"><?= e($es[$i]) ?></p></details>
    <?php elseif ($tr === 'siempre' && isset($es[$i])): ?><p class="traduccion" lang="es"><?= e($es[$i]) ?></p><?php endif ?></div></div>
  <?php endforeach ?>
  <?php if ($x['origen'] === 'clasico'): ?><p class="fuente"><?= te('Texto original, con el vocabulario y la ortografía de su época. La marca […] indica un corte.') ?></p><?php endif ?>
  <?php if ($x['licencia'] || $x['referencia'] || $x['origen'] !== 'propio'): ?><p class="fuente"><?= $x['origen'] === 'ia' ? te('Texto generado con inteligencia artificial.') . ' ' : '' ?><?= e(implode('. ', array_filter([$x['referencia'], $x['licencia']], fn($s) => $s !== ''))) ?></p><?php endif ?>
</article>
<?php require RAIZ . '/vistas/_glosa.php' ?>
<?php require RAIZ . '/vistas/_preguntas.php' ?>
</div>
