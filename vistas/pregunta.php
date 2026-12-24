<?php $tp = tipos_ejercicio(); ?><p><a href="<?= url('texto', ['id' => $q['texto_id']]) ?>"><?= te('Volver al texto') ?></a></p><h1><?= e($titulo) ?></h1>
<form class="ficha-form ancha" method="post" action="<?= url('pregunta_guardar') ?>"><?= campo_ficha() ?><input type="hidden" name="id" value="<?= (int) $q['id'] ?>"><input type="hidden" name="texto_id" value="<?= (int) $q['texto_id'] ?>">
<div class="fila"><div><label for="tipo"><?= te('Forma de responder') ?></label><?= selector('tipo', array_map(fn($a) => $a['nombre'], $tp), $q['tipo']) ?></div><div><label for="habilidad"><?= te('Tipo de comprensión') ?></label><?= selector('habilidad', HABILIDADES, $q['habilidad']) ?></div></div>
<label for="enunciado"><?= te('Pregunta en inglés') ?></label><textarea id="enunciado" name="enunciado" lang="en" rows="2" maxlength="500" required><?= e($q['enunciado']) ?></textarea>
<label for="respuestas"><?= te('Respuestas') ?></label><textarea id="respuestas" name="respuestas" lang="en" rows="5" required><?= e($q['respuestas']) ?></textarea>
<?php foreach ($tp as $k => $a): ?><small data-para="<?= $k ?>"><b><?= te($a['nombre']) ?>:</b> <?= te($a['ayuda']) ?></small><?php endforeach ?>
<label for="explicacion"><?= te('Explicación en español') ?></label><textarea id="explicacion" name="explicacion" rows="3"><?= e($q['explicacion']) ?></textarea>
<button class="principal"><?= te('Guardar pregunta') ?></button></form>
