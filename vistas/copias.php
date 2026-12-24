<?php $clase = fn($n) => str_contains($n, '_semanal') ? 'Semanal' : (str_contains($n, '_antes') ? 'Antes de restaurar' : 'Manual'); ?>
<h1><?= te('Copias de seguridad') ?></h1>
<p><?= te('Cada copia guarda todo: cuentas, progreso, configuración y contenidos. La aplicación crea una por semana cuando usted entra y conserva las ocho últimas.') ?></p>
<p><?= te('Descargue una de vez en cuando: si se pierde el hosting, se pierden también las copias que están en él. El archivo contiene datos personales; guárdelo en un lugar privado.') ?></p>
<form method="post" action="<?= url('copia_crear') ?>"><?= campo_ficha() ?><button class="principal"><?= te('Crear una copia ahora') ?></button></form>
<?php if ($lista): ?><div class="deslizar"><table class="datos"><thead><tr><th><?= te('Fecha') ?></th><th><?= te('Clase') ?></th><th class="num"><?= te('Tamaño') ?></th><th></th></tr></thead><tbody><?php foreach ($lista as $c): ?><tr><td><?= date('d/m/Y H:i', $c['fecha']) ?></td><td><?= te($clase($c['archivo'])) ?></td><td class="num"><?= max(1, round($c['tamano'] / 1024)) ?> KB</td><td><a href="<?= url('copia_bajar', ['archivo' => $c['archivo']]) ?>"><?= te('Descargar') ?></a></td></tr><?php endforeach ?></tbody></table></div><?php endif ?>
<h2><?= te('Restaurar') ?></h2><p><?= te('Reemplaza todos los datos actuales por los de la copia, incluidas las claves de acceso. Antes se guarda una copia de la situación actual.') ?></p>
<form class="ficha-form" method="post" enctype="multipart/form-data" action="<?= url('copia_restaurar') ?>" data-confirmar="<?= te('Se reemplazarán todos los datos actuales. ¿Continuar?') ?>"><?= campo_ficha() ?>
<label for="archivo"><?= te('Copia guardada en el hosting') ?></label><select id="archivo" name="archivo"><option value=""><?= te('Usar un archivo de mi equipo') ?></option><?php foreach ($lista as $c): ?><option value="<?= e($c['archivo']) ?>"><?= date('d/m/Y H:i', $c['fecha']) ?>, <?= te($clase($c['archivo'])) ?></option><?php endforeach ?></select>
<label for="subida"><?= te('Archivo de mi equipo') ?></label><input type="file" id="subida" name="subida" accept=".gz"><small><?= te('Termina en .json.gz') ?></small>
<label for="clave"><?= te('Su clave, para confirmar') ?></label><input type="password" id="clave" name="clave" autocomplete="current-password" required>
<button><?= te('Restaurar los datos') ?></button></form>
