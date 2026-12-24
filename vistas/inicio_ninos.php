<h1><?= te('Hola, %s', yo()['nombre']) ?></h1>
<p><?= te('Elige una historia.') ?></p>
<?php if ($repaso['toca'] + $repaso['nuevas']): ?><p><a class="boton" href="<?= url('repaso') ?>"><?= te('Jugar con mis palabras') ?></a></p><?php endif ?>
<ul class="historias"><?php foreach ($textos as $x): $d = explode("\n", $x['dibujos'])[0]; ?>
<li><a href="<?= url('leer', ['id' => $x['id']]) ?>"><?= dibujo($d) ?><span lang="<?= LENGUA ?>"><?= e($x['titulo']) ?></span><?php if ($x['veces']): ?><small><?= te('Ya la leíste') ?></small><?php endif ?></a></li><?php endforeach ?></ul>
<?php if (!$textos): ?><p><?= te('Todavía no hay historias.') ?></p><?php endif ?>
