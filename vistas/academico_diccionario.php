<p><a href="<?= url('academico') ?>"><?= te('Volver a Lectura académica') ?></a></p><h1><?= te('Diccionario académico') ?></h1>
<p><?= te('Palabras y expresiones de los textos científicos, con la función que cumplen en el argumento.') ?></p>
<form method="post" action="<?= url('estudiar_nuevas') ?>"><?= campo_ficha() ?><input type="hidden" name="modulo" value="academico"><button class="principal"><?= te('Aprender cinco nuevas') ?></button></form>
<form class="filtros" method="get"><input type="hidden" name="r" value="academico_diccionario">
<div><label for="q"><?= te('Buscar') ?></label><input type="search" id="q" name="q" value="<?= e($f['q']) ?>"></div>
<div><label for="categoria"><?= te('Categoría') ?></label><?= selector('categoria', ['' => 'Todas'] + CATEGORIAS_ACAD, $f['categoria']) ?></div>
<div><label for="estado"><?= te('Estado') ?></label><?= selector('estado', ['' => 'Todas', 'sin' => 'Sin guardar'] + ESTADOS, $f['estado']) ?></div><button><?= te('Filtrar') ?></button></form>
<?php $c = ''; if ($lista): ?><?php foreach ($lista as $n): if ($n['academica'] !== $c): ?><?= $c ? '</ul>' : '' ?><h2><?= te(CATEGORIAS_ACAD[$c = $n['academica']]) ?></h2><ul class="textos"><?php endif ?>
<li><a class="titulo-en" lang="<?= LENGUA ?>" href="<?= url('ficha', ['id' => $n['id'], 'desde' => 'academico']) ?>"><?= e($n['termino']) ?></a><span class="nivel"><?= e($n['nivel']) ?></span><p><span class="es" lang="es"><?= e($n['significado']) ?></span><?= $n['funcion'] !== '' ? '. ' . e($n['funcion']) . '.' : '' ?><?php if ($n['mi_estado']): ?> <b><?= te(ESTADOS[$n['mi_estado']]) ?></b><?php endif ?></p></li><?php endforeach ?></ul>
<?php else: ?><p><?= te('Ninguna ficha coincide.') ?> <a href="<?= url('academico_diccionario') ?>"><?= te('Quitar los filtros') ?></a></p><?php endif ?>
