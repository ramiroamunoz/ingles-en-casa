<section class="entrada">
  <h1><?= te('Aprender inglés, a su manera') ?></h1>
  <form method="post" action="<?= url('entrar_ok') ?>">
    <?= campo_ficha() ?>
    <?php if ($error): ?><p class="aviso mal" role="alert"><?= e($error) ?></p><?php endif ?>
    <label for="usuario"><?= te('Usuario') ?></label>
    <input id="usuario" name="usuario" value="<?= e($usuario) ?>" autocomplete="username" autocapitalize="none" spellcheck="false" maxlength="40" required autofocus>
    <label for="clave"><?= te('Contraseña o PIN') ?></label>
    <input id="clave" name="clave" type="password" autocomplete="current-password" required>
    <button class="principal"><?= te('Entrar') ?></button>
  </form>
</section>
