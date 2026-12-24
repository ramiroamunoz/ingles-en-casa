<p><a href="<?= url('diccionario') ?>"><?= te('Volver al diccionario') ?></a></p>
<h1 lang="<?= LENGUA ?>" class="titulo-en"><?= e($d['termino']) ?> <?= boton_voz($d['termino']) ?></h1>
<?php if ($n) require RAIZ . '/vistas/_entrada.php' ?>
<p><?= te('Aciertos: %d. Fallos: %d.', $d['aciertos'], $d['fallos']) ?> <?= $d['proximo'] ? te('Próximo repaso: %s', date('d/m/Y', strtotime($d['proximo']))) : '' ?><?php if ($n && $n['tipo'] !== 'palabra' && !es_nino()): ?> <a href="<?= url('ficha', ['id' => $n['id']]) ?>"><?= te('Ver la ficha completa') ?></a><?php endif ?></p>
<form class="ficha-form" method="post" action="<?= url('mi_palabra_guardar') ?>"><?= campo_ficha() ?><input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
<label for="estado"><?= te('Estado') ?></label><?= selector('estado', ESTADOS, $d['estado']) ?>
<label for="significado"><?= te('Mi significado') ?></label><input id="significado" name="significado" value="<?= e($d['significado']) ?>" maxlength="255" required>
<label for="nota"><?= te('Mi nota') ?></label><textarea id="nota" name="nota" rows="2" maxlength="400"><?= e($d['nota']) ?></textarea>
<fieldset><legend><?= te('Colecciones') ?></legend><?php foreach ($colecciones as $k): ?><label class="casilla"><input type="checkbox" name="colecciones[]" value="<?= (int) $k['id'] ?>"<?= $k['puesta'] ? ' checked' : '' ?>> <?= e($k['nombre']) ?></label><?php endforeach ?>
<label for="coleccion_nueva"><?= te('Colección nueva') ?></label><input id="coleccion_nueva" name="coleccion_nueva" maxlength="80"></fieldset>
<button class="principal"><?= te('Guardar cambios') ?></button></form>
<form method="post" action="<?= url('palabra_quitar') ?>" data-confirmar="<?= te('¿Quitar esta palabra de su diccionario?') ?>"><?= campo_ficha() ?><input type="hidden" name="id" value="<?= (int) $d['id'] ?>"><button class="texto"><?= te('Quitar del diccionario') ?></button></form>
