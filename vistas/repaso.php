<?php $hay = $c['toca'] + $c['nuevas']; ?>
<h1><?= te('Repaso') ?></h1>
<?php if ($hay): ?>
<p><?= te('Para repasar hoy: %d. Palabras nuevas: %d.', $c['toca'], $c['nuevas']) ?><?php if (!es_nino()): ?> <?= te('Cada sesión incluye hasta %d.', config('repaso_cantidad')) ?><?php endif ?></p>
<div class="acciones"><?php if ($abierta): ?><form method="post" action="<?= url('repaso_iniciar') ?>"><?= campo_ficha() ?><button class="principal" name="seguir" value="1"><?= te('Seguir donde quedé') ?></button></form><?php endif ?>
<form method="post" action="<?= url('repaso_iniciar') ?>"><?= campo_ficha() ?><button<?= $abierta ? '' : ' class="principal"' ?>><?= te('Empezar el repaso') ?></button></form></div>
<?php elseif ($c['siguiente']): ?><p><?= te('Está al día. El próximo repaso es el %s.', date('d/m/Y', strtotime($c['siguiente']))) ?></p>
<?php else: ?><p><?= te('Guarde palabras mientras lee y aparecerán aquí para repasarlas.') ?></p><p><a class="boton" href="<?= url('lecturas') ?>"><?= te('Elegir una lectura') ?></a></p><?php endif ?>
<?php if (!es_nino()): ?><p><small><?= te('Cada acierto aleja el próximo repaso: %s días. Puede cambiarlo en Configuración.', implode(', ', config('repaso_intervalos'))) ?></small></p>
<h2><?= te('Aprender algo nuevo') ?></h2><p><?= te('Guarda cinco fichas de su nivel y las practica en el momento.') ?></p>
<div class="acciones"><?php foreach (['phrasal' => 'Cinco phrasal verbs', 'expresiones' => 'Cinco expresiones'] as $k => $n): ?><form method="post" action="<?= url('estudiar_nuevas') ?>"><?= campo_ficha() ?><input type="hidden" name="modulo" value="<?= $k ?>"><button><?= te($n) ?></button></form><?php endforeach ?></div>
<?php if ($dificiles): ?><h2><?= te('Las que más le cuestan') ?></h2><ul class="lista-simple"><?php foreach ($dificiles as $d): ?><li><span><a lang="<?= LENGUA ?>" href="<?= url('mi_palabra', ['id' => $d['id']]) ?>"><?= e($d['termino']) ?></a> <span class="es"><?= e($d['significado']) ?></span></span><small><?= te('Fallos: %d', $d['fallos']) ?></small></li><?php endforeach ?></ul><?php endif ?><?php endif ?>
