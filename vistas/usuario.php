<p><a href="<?= url('usuarios') ?>"><?= te('Volver a Personas') ?></a></p><h1><?= e($titulo) ?></h1>
<form class="ficha-form" method="post" action="<?= url('usuario_guardar') ?>"><?= campo_ficha() ?><input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
<label for="nombre"><?= te('Nombre o apodo') ?></label><input id="nombre" name="nombre" value="<?= e($u['nombre']) ?>" maxlength="60" required>
<label for="usuario"><?= te('Usuario para entrar') ?></label><input id="usuario" name="usuario" value="<?= e($u['usuario']) ?>" maxlength="40" autocapitalize="none" spellcheck="false" autocomplete="off" required><small><?= te('Letras sin tilde, números, puntos o guiones.') ?></small>
<label for="grupo"><?= te('Grupo de edad') ?></label><?= selector('grupo', GRUPOS, $u['grupo']) ?><small><?= te('Niños usa pantallas con dibujos, letra grande y una oración por página.') ?></small>
<label for="rol"><?= te('Rol') ?></label><?= selector('rol', ['estudiante' => 'Estudiante', 'editor' => 'Editor: también crea contenidos', 'admin' => 'Administrador: también gestiona personas'], $u['rol']) ?>
<label class="casilla"><input type="checkbox" name="usa_pin" value="1"<?= $u['usa_pin'] ? ' checked' : '' ?>> <?= te('Entra con un PIN de números (recomendado para niños)') ?></label>
<label for="clave"><?= $u['id'] ? te('Clave nueva (déjela vacía para no cambiarla)') : te('Contraseña o PIN') ?></label><input type="password" id="clave" name="clave" autocomplete="new-password"<?= $u['id'] ? '' : ' required' ?>><small><?= te('Contraseña: al menos 8 caracteres. PIN: de 4 a 8 números.') ?></small>
<label class="casilla"><input type="checkbox" name="puede_configurar" value="1"<?= $u['puede_configurar'] ? ' checked' : '' ?>> <?= te('Puede cambiar su propia configuración') ?></label>
<?php if ($u['id'] && $u['id'] != yo()['id']): ?><label class="casilla"><input type="checkbox" name="activo" value="1"<?= $u['activo'] ? ' checked' : '' ?>> <?= te('Cuenta activa') ?></label><?php endif ?>
<button class="principal"><?= te('Guardar') ?></button></form>
