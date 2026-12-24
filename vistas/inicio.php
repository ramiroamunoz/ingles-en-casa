<?php $u = yo(); $r1 = array_shift($recomendadas); ?>
<?php if (!$diagnostico && puede('configurar') && !$ultimas): ?>
<section class="llamado"><p><?= te('Para recomendarle lecturas adecuadas conviene conocer su nivel. La prueba tiene 24 preguntas y toma unos diez minutos.') ?></p>
<p class="acciones"><a class="boton" href="<?= url('diagnostico') ?>"><?= te('Hacer la prueba') ?></a> <a href="<?= url('configuracion') ?>"><?= te('Elegir mi nivel yo mismo') ?></a></p></section>
<?php endif ?>
<?php if ($r1): $ini = preg_split('/\n\s*\n/', $r1['comienzo'])[0]; $ini = mb_strlen($ini) > 170 ? preg_replace('/\s+\S*$/u', '', mb_substr($ini, 0, 170)) . '…' : $ini; ?>
<section class="portada<?= $r1['portada'] !== '' ? ' ilustrada' : '' ?>"><?= portada($r1['portada']) ?><div>
  <p class="comienzo" lang="<?= LENGUA ?>"><?= e($ini) ?></p>
  <h1 lang="<?= LENGUA ?>"><?= e($r1['titulo']) ?></h1>
  <?php if ($r1['autor'] !== ''): ?><p><?= $r1['origen'] === 'adaptado' ? te('Adaptado de %s', $r1['autor']) : e($r1['autor']) ?></p><?php endif ?>
  <p><?= te('Su próxima lectura: nivel %s, %d palabras.', $r1['nivel'], $r1['palabras']) ?></p>
  <a class="boton" href="<?= url('leer', ['id' => $r1['id']]) ?>"><?= te('Leer') ?></a></div>
</section>
<?php else: ?>
<section class="portada"><h1><?= te('Hola, %s', $u['nombre']) ?></h1><p><?= te('No quedan lecturas nuevas con su configuración actual. Puede releer una o ampliar los niveles y temas.') ?></p>
<p class="acciones"><a class="boton" href="<?= url('lecturas') ?>"><?= te('Ver todas las lecturas') ?></a><?php if (puede('configurar')): ?> <a href="<?= url('configuracion') ?>"><?= te('Cambiar la configuración') ?></a><?php endif ?></p></section>
<?php endif ?>
<?php if ($sesion): $h = count(array_filter($sesion['pasos'], fn($p) => !empty($p['hecho']))); ?><section class="aviso-repaso"><p><?= te('Tiene una sesión en curso: %d de %d pasos.', $h, count($sesion['pasos'])) ?></p><a class="boton" href="<?= url('sesion', ['id' => $sesion['id']]) ?>"><?= te('Seguir la sesión') ?></a></section><?php elseif ($ultimas || $diagnostico): ?><section class="aviso-repaso"><p><?= te('Estudie %d minutos con una sesión preparada para usted.', config('sesion_duracion')) ?></p><form method="post" action="<?= url('sesion_crear') ?>"><?= campo_ficha() ?><input type="hidden" name="automatica" value="1"><input type="hidden" name="duracion" value="<?= config('sesion_duracion') ?>"><button class="principal"><?= te('Empezar sesión') ?></button></form></section><?php endif ?>
<?php $hay = $repaso['toca'] + $repaso['nuevas']; if ($hay): ?><section class="aviso-repaso"><p><?= $repaso['toca'] ? te('Hoy toca repasar: %d. Palabras nuevas por estudiar: %d.', $repaso['toca'], $repaso['nuevas']) : te('Palabras nuevas por estudiar: %d.', $repaso['nuevas']) ?></p><a class="boton" href="<?= url('repaso') ?>"><?= te('Repasar') ?></a></section><?php endif ?>
<div class="columnas">
<section>
  <?php if ($pendiente && (!$r1 || $pendiente['texto_id'] != $r1['id'])): $tot = count(json_decode($pendiente['ejercicios'], true) ?: []); ?>
  <h2><?= te('Quedó a medias') ?></h2>
  <p><a class="titulo-en" lang="<?= LENGUA ?>" href="<?= url('leer', ['id' => $pendiente['texto_id']]) ?>"><?= e($pendiente['titulo']) ?></a><br><?= te('Respondió %d de %d preguntas.', $pendiente['hechas'], $tot) ?></p>
  <?php endif ?>
  <?php if ($recomendadas): ?><h2><?= te('También a su nivel') ?></h2><ul class="textos"><?php foreach ($recomendadas as $x) require RAIZ . '/vistas/_fila_texto.php' ?></ul><?php endif ?>
  <?php if ($ultimas): ?><h2><?= te('Últimas lecturas') ?></h2>
  <ul class="lista-simple"><?php foreach ($ultimas as $l): ?><li><span><a lang="<?= LENGUA ?>" href="<?= url('resultado', ['lectura' => $l['id']]) ?>"><?= e($l['titulo']) ?></a><small><?= e($l['nivel']) ?>, <?= date('d/m/Y', strtotime($l['terminada'])) ?></small></span><span><?= te('%d de %d', $l['aciertos'], $l['total']) ?></span></li><?php endforeach ?></ul><?php endif ?>
</section>
<aside>
  <h2><?= te('Mis palabras') ?></h2>
  <?php $tp = array_sum($palabras); if ($tp): ?>
  <ul class="cuentas"><?php foreach (ESTADOS as $k => $n): ?><li><a href="<?= url('diccionario', ['estado' => $k]) ?>"><span class="punto <?= $k ?>"></span><?= te($n) ?></a> <b><?= (int) ($palabras[$k] ?? 0) ?></b></li><?php endforeach ?></ul>
  <?php else: ?><p><?= te('Toque cualquier palabra mientras lee y guárdela aquí para repasarla.') ?></p><?php endif ?>
  <p><?= te('Nivel de lectura: %s', config('nivel_lectura')) ?></p>
</aside>
</div>
