<h1><?= te('Prueba de nivel') ?></h1>
<p><?= te('Las preguntas van de lo más sencillo a lo más difícil. Si no sabe una, déjela en blanco: adivinar solo le daría lecturas demasiado difíciles.') ?></p>
<p><?= te('El resultado es una orientación para elegir lecturas, no un certificado de nivel.') ?></p>
<form class="preguntas" method="post" action="<?= url('diagnostico_ok') ?>" novalidate><?= campo_ficha() ?>
<ol><?php foreach ($preguntas as $q): ?><li><fieldset><legend lang="<?= LENGUA ?>"><?= e($q['enunciado']) ?></legend><?= tipos_ejercicio()[$q['tipo']]['mostrar']($q, 'p' . $q['id']) ?></fieldset></li><?php endforeach ?></ol>
<button class="principal"><?= te('Ver mi nivel') ?></button></form>
