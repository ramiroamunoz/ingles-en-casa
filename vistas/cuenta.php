<h1><?= te('Mi cuenta') ?></h1><p><?= e(yo()['nombre']) ?>, <?= te('usuario') ?> <b><?= e(yo()['usuario']) ?></b></p>
<form class="ficha-form" method="post" action="<?= url('cuenta_guardar') ?>"><?= campo_ficha() ?>
<label for="idioma"><?= te('Idioma de la aplicación') ?></label><?= selector('idioma', ['es' => 'Español', 'en' => 'English'], yo()['idioma']) ?>
<h2><?= te('Cambiar la clave') ?></h2>
<label for="actual"><?= te('Clave actual') ?></label><input type="password" id="actual" name="actual" autocomplete="current-password">
<label for="nueva"><?= te('Clave nueva') ?></label><input type="password" id="nueva" name="nueva" autocomplete="new-password">
<small><?= yo()['usa_pin'] ? te('De 4 a 8 números.') : te('Al menos 8 caracteres.') ?></small>
<button class="principal"><?= te('Guardar cambios') ?></button></form>
