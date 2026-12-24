<?php $b = array_sum(array_column($r, 'bien')); ?>
<h1><?= $r ? te('Recordó %d de %d', $b, count($r)) : te('Repaso terminado') ?></h1>
<?php if ($r): ?><p><?= te('Las que falló volverán antes; las que acertó, más adelante.') ?></p>
<ul class="lista-simple"><?php foreach ($r as $x): ?><li><span><b lang="<?= LENGUA ?>"><?= e($x['termino']) ?></b> <span class="es"><?= e($x['significado']) ?></span><br><small class="<?= $x['bien'] ? 'acierto' : 'es' ?>"><?= $x['bien'] ? te('Correcto.') : te('No es correcto.') ?></small></span><small><?= $x['estado'] === 'conocida' ? te('Conocida') : ($x['proximo'] ? te('Próximo repaso: %s', date('d/m/Y', strtotime($x['proximo']))) : '') ?></small></li><?php endforeach ?></ul><?php endif ?>
<?php require RAIZ . '/vistas/_seguir.php' ?>
<p class="acciones"><a class="boton" href="<?= url('inicio') ?>"><?= te('Volver al inicio') ?></a> <?php if ($c['toca'] + $c['nuevas']): ?><a href="<?= url('repaso') ?>"><?= te('Hacer otra sesión') ?></a><?php endif ?></p>
