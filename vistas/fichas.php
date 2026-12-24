<h1><?= e($titulo) ?></h1>
<p><?= $m === 'phrasal' ? te('Un verbo más una partícula suelen formar un significado nuevo. Cada ficha explica sus sentidos, dónde va el objeto y el error más habitual.') : te('Expresiones fijas, combinaciones frecuentes y conectores, con su contexto de uso.') ?></p>
<form method="post" action="<?= url('estudiar_nuevas') ?>"><?= campo_ficha() ?><input type="hidden" name="modulo" value="<?= e($m) ?>"><button class="principal"><?= te('Aprender cinco nuevas') ?></button></form>
<form class="filtros" method="get"><input type="hidden" name="r" value="fichas"><input type="hidden" name="modulo" value="<?= e($m) ?>">
<div><label for="q"><?= te('Buscar') ?></label><input type="search" id="q" name="q" value="<?= e($f['q']) ?>"></div>
<div><label for="nivel"><?= te('Nivel') ?></label><?= selector('nivel', ['' => 'Todos'] + array_filter(lista_niveles(), fn($n) => !str_contains($n, '+')), $f['nivel']) ?></div>
<?php if ($m === 'phrasal'): ?><div><label for="uso"><?= te('Uso') ?></label><?= selector('uso', ['' => 'Todos'] + USOS, $f['uso']) ?></div><?php endif ?>
<div><label for="estado"><?= te('Estado') ?></label><?= selector('estado', ['' => 'Todas', 'sin' => 'Sin guardar'] + ESTADOS, $f['estado']) ?></div><button><?= te('Filtrar') ?></button></form>
<?php if ($lista): ?><p><?= te('Fichas: %d', count($lista)) ?></p><ul class="textos"><?php foreach ($lista as $n): ?><li><a class="titulo-en" lang="<?= LENGUA ?>" href="<?= url('ficha', ['id' => $n['id']]) ?>"><?= e($n['termino']) ?></a><span class="nivel"><?= e($n['nivel']) ?></span><p><span class="es" lang="es"><?= e($n['significado']) ?></span><?= $n['cuantas'] > 1 ? '. ' . te('Tiene %d significados.', $n['cuantas']) : '' ?><?php if ($n['mi_estado']): ?> <b><?= te(ESTADOS[$n['mi_estado']]) ?></b><?php endif ?></p></li><?php endforeach ?></ul>
<?php else: ?><p><?= te('Ninguna ficha coincide.') ?> <a href="<?= url('fichas', ['modulo' => $m]) ?>"><?= te('Quitar los filtros') ?></a></p><?php endif ?>
