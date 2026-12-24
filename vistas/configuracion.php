<?php $oculto = campo_ficha() . ($ajena ? '<input type="hidden" name="persona" value="' . (int) $u['id'] . '">' : ''); $grupos = [];
foreach ($ops as $k => $o) $grupos[$o['grupo']][$k] = $o; ?>
<h1><?= e($titulo) ?></h1>
<?php $otra = $ajena ? ['persona' => $u['id']] : []; if ($acad): ?><p><a href="<?= url('configuracion', $otra) ?>"><?= te('Volver a la configuración general') ?></a></p><?php elseif ($u['grupo'] !== 'ninos'): ?><p><a href="<?= url('configuracion', $otra + ['seccion' => 'academico']) ?>"><?= te('Configurar la lectura académica') ?></a></p><?php endif ?>
<?php if ($ajena): ?><p><?= te('Está cambiando la configuración de %s.', $u['nombre']) ?></p><?php endif ?>
<?php if (!$acad): ?><section class="perfiles"><h2><?= te('Perfiles') ?></h2>
<p><?= te('Cada perfil guarda una configuración completa. Sirve para alternar, por ejemplo, entre lecturas cortas y estudio intenso.') ?></p>
<?php foreach ($perfiles as $p): $uso = $p['id'] == $u['perfil_id']; ?>
<form method="post" action="<?= url('perfil') ?>"><?= $oculto ?><input type="hidden" name="perfil" value="<?= (int) $p['id'] ?>">
<span><b><?= e($p['nombre']) ?></b><?= $uso ? ' (' . te('en uso') . ')' : '' ?></span><?php if (!$uso): ?><button name="accion" value="usar"><?= te('Usar') ?></button> <button class="texto" name="accion" value="borrar" data-confirmar="<?= te('¿Borrar este perfil?') ?>"><?= te('Borrar') ?></button><?php endif ?></form><?php endforeach ?>
<details><summary><?= te('Crear o renombrar un perfil') ?></summary><form class="filtros" method="post" action="<?= url('perfil') ?>"><?= $oculto ?>
<div><label for="nombre"><?= te('Nombre') ?></label><input id="nombre" name="nombre" maxlength="80" required></div>
<button name="accion" value="crear"><?= te('Crear como copia') ?></button> <button name="accion" value="renombrar"><?= te('Renombrar el actual') ?></button></form></details>
<?php if ($versiones): ?><details><summary><?= te('Recuperar una configuración anterior') ?></summary><form class="filtros" method="post" action="<?= url('perfil') ?>"><?= $oculto ?>
<div><label for="version"><?= te('Guardada hasta el') ?></label><select id="version" name="version"><?php foreach ($versiones as $v): ?><option value="<?= (int) $v['id'] ?>"><?= date('d/m/Y H:i:s', strtotime($v['creado'])) ?></option><?php endforeach ?></select></div>
<button name="accion" value="restaurar"><?= te('Recuperar') ?></button></form></details><?php endif ?></section><?php endif ?>
<form class="opciones-form" method="post" action="<?= url('config_guardar') ?>"><?= $oculto ?><?php if ($acad): ?><input type="hidden" name="seccion" value="academico"><?php endif ?>
<?php foreach ($grupos as $g => $ops): ?><fieldset><legend><?= te($g) ?></legend>
<?php foreach ($ops as $k => $o): $v = $valores[$k]; $n = "o[$k]"; ?><div class="opcion-config">
<?php if ($o['tipo'] === 'si_no'): ?><label class="casilla"><input type="checkbox" name="<?= $n ?>" value="1"<?= $v ? ' checked' : '' ?>> <?= te($o['etiqueta']) ?></label>
<?php elseif ($o['tipo'] === 'varias'): ?><span class="rotulo" id="r_<?= $k ?>"><?= te($o['etiqueta']) ?></span><div class="casillas" role="group" aria-labelledby="r_<?= $k ?>"><?php foreach ($o['valores'] as $a => $b): ?><label class="casilla"><input type="checkbox" name="<?= $n ?>[]" value="<?= e($a) ?>"<?= in_array((string) $a, array_map('strval', $v), true) ? ' checked' : '' ?>> <?= te($b) ?></label><?php endforeach ?></div>
<?php elseif ($o['tipo'] === 'lista'): ?><label for="<?= $n ?>"><?= te($o['etiqueta']) ?></label><input id="<?= $n ?>" name="<?= $n ?>" value="<?= e(implode(', ', $v)) ?>" inputmode="numeric" maxlength="80">
<?php else: ?><label for="<?= $n ?>"><?= te($o['etiqueta']) ?></label><?= $o['tipo'] === 'numero' ? '<input type="number" id="' . $n . '" name="' . $n . '" min="' . $o['valores']['min'] . '" max="' . $o['valores']['max'] . '" value="' . (int) $v . '">' : selector($n, $o['tipo'] === 'nivel' ? lista_niveles() : $o['valores'], (string) $v) ?><?php endif ?>
<?php if ($k === 'fuente'): ?><p class="muestra" lang="en" data-muestra="<?= $u['grupo'] === 'ninos' ? 'andika' : 'literata' ?>">The quick brown fox jumps over the lazy dog. “I found out why,” she said. 1 I l, 0 O</p><?php endif ?>
<?php if ($o['ayuda']): ?><small><?= te($o['ayuda']) ?></small><?php endif ?></div><?php endforeach ?></fieldset><?php endforeach ?>
<button class="principal"><?= te('Guardar configuración') ?></button></form>
