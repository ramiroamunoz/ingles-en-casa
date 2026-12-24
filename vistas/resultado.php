<?php $pc = $l['total'] ? round(100 * $l['aciertos'] / $l['total']) : null; $min = max(1, (int) round($l['segundos'] / 60)); ?>
<h1><?= $l['total'] ? te('%d de %d respuestas correctas', $l['aciertos'], $l['total']) : te($l['clase'] === 'practica' ? 'Práctica terminada' : 'Lectura terminada') ?></h1>
<p><span<?= $l['clase'] === 'lectura' ? ' lang="en"' : '' ?> class="titulo-en"><?= e($l['titulo']) ?></span>. <?= $l['segundos'] ? te('Tiempo: %d min.', $min) : '' ?></p>
<?php if ($pc !== null && !es_nino() && $l['clase'] === 'lectura'): ?><p><?= $pc >= 85 ? te('Comprendió muy bien este texto. Puede probar uno algo más difícil.') : ($pc >= 60 ? te('Buena comprensión. Revise las respuestas que falló antes de seguir.') : te('Este texto le resultó difícil. Vuelva a leerlo con las explicaciones a mano o elija uno más sencillo.')) ?></p><?php endif ?>
<ol class="revision"><?php foreach ($resp as $q): ?>
<li class="<?= $q['correcta'] ? 'bien' : 'mal' ?>"><p lang="en"><?= e($q['enunciado']) ?></p>
<?php if ($q['correcta']): ?><p><b><?= te('Correcto.') ?></b> <span lang="en"><?= e($q['solucion']) ?></span></p>
<?php else: ?><p><b><?= te('No es correcto.') ?></b> <?= $q['respuesta'] !== '' ? te('Respuesta dada:') . ' <span lang="en">' . e(rtrim($q['respuesta'], '.')) . '</span>.' : te('Sin respuesta.') ?> <?= te('La respuesta es:') ?> <span lang="en"><?= e($q['solucion']) ?></span></p><?php endif ?>
<?php if ($q['explicacion'] !== ''): ?><p class="explica"><?= e($q['explicacion']) ?></p><?php endif ?></li><?php endforeach ?></ol>
<?php require RAIZ . '/vistas/_seguir.php' ?>
<p class="acciones"><a class="boton" href="<?= url('inicio') ?>"><?= te('Seguir') ?></a> <?php if ($l['clase'] === 'practica'): ?><a href="<?= url('practicar') ?>"><?= te('Practicar otra vez') ?></a><?php endif ?><?php if ($l['texto_id']): ?><a href="<?= url('leer', ['id' => $l['texto_id']]) ?>"><?= te('Leer otra vez') ?></a><?php endif ?></p>
