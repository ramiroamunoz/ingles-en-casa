<?php // Enlace al siguiente paso cuando lo terminado formaba parte de una sesión.
$ses = fila('SELECT * FROM sesiones_estudio WHERE usuario_id=? AND iniciada > NOW() - INTERVAL 2 DAY ORDER BY id DESC LIMIT 1', [yo()['id']]);
$abierta_ses = $ses && !$ses['terminada']; if ($abierta_ses) $ses = revisar_sesion($ses);
if ($abierta_ses): $sig = array_filter($ses['pasos'], fn($p) => empty($p['hecho'])); ?>
<section class="aviso-repaso"><p><?= $sig ? te('Siguiente paso de su sesión: %s.', describir_paso(reset($sig))) : te('Completó todos los pasos de su sesión.') ?></p><a class="boton" href="<?= url('sesion', ['id' => $ses['id']]) ?>"><?= $sig ? te('Seguir la sesión') : te('Ver la sesión') ?></a></section><?php endif ?>
