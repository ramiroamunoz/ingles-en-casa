<?php $momento = config('explicaciones') === 'momento'; ?>
<form class="preguntas" id="preguntas" method="post" action="<?= url('terminar') ?>" data-momento="<?= $momento ? 1 : 0 ?>">
<?= campo_ficha() ?><input type="hidden" name="lectura" value="<?= (int) $lectura['id'] ?>"><input type="hidden" name="segundos" value="0">
<h2><?= te('Preguntas') ?></h2>
<ol><?php foreach ($ejercicios as $ej): $h = $hechas[$ej['id']] ?? null; $ab = !empty(tipos_ejercicio()[$ej['tipo']]['abierta']); ?>
<li><fieldset data-ejercicio="<?= (int) $ej['id'] ?>"<?= $h ? ' class="hecha"' : '' ?>>
  <legend lang="<?= LENGUA ?>"><?= e($ej['enunciado']) ?></legend> <?= boton_voz(str_replace('___', '…', $ej['enunciado'])) ?>
  <?php if (!empty($ej['generado'])): ?><small><?= te('Ejercicio creado por la aplicación a partir del texto.') ?></small><?php endif ?>
  <?php if ($h && $ab): ?><p class="veredicto <?= $h['correcta'] ? 'bien' : 'mal' ?>"><b><?= $h['correcta'] ? te('Cumple los criterios.') : te('Revise estos puntos.') ?></b> <?= e($h['explicacion']) ?><?php if ($h['solucion'] !== ''): ?> <?= te('Un ejemplo posible:') ?> <span lang="<?= LENGUA ?>"><?= e($h['solucion']) ?></span><?php endif ?></p>
  <?php elseif ($h): ?><p class="veredicto <?= $h['correcta'] ? 'bien' : 'mal' ?>"><b><?= $h['correcta'] ? te('Correcto.') : te('No es correcto.') ?></b> <?php if (!$h['correcta']): ?><?= te('La respuesta es:') ?> <span lang="<?= LENGUA ?>"><?= e(rtrim($h['solucion'], '.')) ?></span>.<?php endif ?> <?= e($h['explicacion']) ?></p>
  <?php else: ?><?= tipos_ejercicio()[$ej['tipo']]['mostrar']($ej, 'p' . $ej['id']) ?>
  <?php if ($momento): ?><button type="button" data-comprobar hidden><?= te('Comprobar') ?></button><?php endif ?>
  <p class="veredicto" role="status" data-textos="<?= e(json_encode($ab ? [t('Cumple los criterios.'), t('Revise estos puntos.'), t('Un ejemplo posible:')] : [t('Correcto.'), t('No es correcto.'), t('La respuesta es:')])) ?>"></p><?php endif ?>
</fieldset></li><?php endforeach ?></ol>
<button class="principal"><?= $ejercicios ? te('Terminar y ver el resultado') : te('Terminar la lectura') ?></button>
</form>
