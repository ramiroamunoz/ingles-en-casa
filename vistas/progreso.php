<?php $pc = fn($a, $b) => $b ? round(100 * $a / $b) . ' %' : te('Sin datos'); $h = intdiv($seg, 3600); $mi = intdiv($seg % 3600, 60); $max = max(10, ceil(max($sem) / 60)); ?>
<h1><?= $ajena ? te('Progreso de %s', $u['nombre']) : te('Mi progreso') ?></h1>
<ul class="cifras">
<li><b><?= (int) ($palabras['conocida'] ?? 0) ?></b><?= te('palabras conocidas') ?></li>
<li><b><?= (int) ($palabras['aprendiendo'] ?? 0) + (int) ($palabras['nueva'] ?? 0) ?></b><?= te('palabras pendientes') ?></li>
<li><b><?= (int) $phrasal['dominados'] ?></b><?= te('phrasal verbs dominados, de %d guardados', $phrasal['guardados']) ?></li>
<li><b><?= (int) $lect['n'] ?></b><?= te('lecturas terminadas') ?></li>
<li><b><?= $pc($lect['b'], $lect['t']) ?></b><?= te('de aciertos en lectura') ?></li>
<li><b><?= $pc($rep['b'], $rep['n']) ?></b><?= te('de aciertos en repaso') ?></li>
<li><b><?= $h ? "$h h $mi min" : "$mi min" ?></b><?= te('de estudio en total') ?></li>
<li><b><?= e($nivel) ?></b><?= te('nivel de lectura actual') ?></li></ul>
<h2><?= te('Minutos de estudio por semana') ?></h2>
<table class="datos barras"><tbody><?php foreach ($sem as $k => $v): $m = $v ? max(1, (int) round($v / 60)) : 0; ?><tr><td class="fecha"><?= date('d/m', strtotime($k)) ?></td><td><progress max="<?= $max ?>" value="<?= $m ?>" aria-hidden="true"></progress></td><td class="num"><?= $m ?> min</td></tr><?php endforeach ?></tbody></table>
<p><small><?= te('Cada barra es una semana, identificada por su lunes.') ?></small></p>
<h2><?= te('Comprensión por tipo de pregunta') ?></h2>
<?php if ($hab): ?><table class="datos barras"><tbody><?php foreach ($hab as $f): ?><tr><td><?= te(HABILIDADES[$f['habilidad']] ?? $f['habilidad']) ?></td><td><progress max="<?= (int) $f['n'] ?>" value="<?= (int) $f['b'] ?>" aria-hidden="true"></progress></td><td class="num"><?= round(100 * $f['b'] / $f['n']) ?> %<small><?= te('%d de %d', $f['b'], $f['n']) ?></small></td></tr><?php endforeach ?></tbody></table>
<p><small><?= te('De menor a mayor porcentaje de aciertos. Con pocas respuestas, el dato es solo orientativo.') ?></small></p>
<?php else: ?><p><?= te('Aparecerá cuando responda las preguntas de una lectura.') ?></p><?php endif ?>
<?php if ($acad): ?><h2><?= te('Lectura académica') ?></h2><p><?= te('Lecturas académicas terminadas: %d.', $nacad) ?></p><table class="datos"><tbody><?php foreach ($acad as $f): ?><tr><td><?= te(HABILIDADES[$f['habilidad']] ?? $f['habilidad']) ?></td><td class="num"><?= round(100 * $f['b'] / $f['n']) ?> %</td><td class="num"><?= te('%d de %d', $f['b'], $f['n']) ?></td></tr><?php endforeach ?></tbody></table><?php endif ?>
<?php if ($cat): ?><h2><?= te('Práctica por categoría') ?></h2><table class="datos"><tbody><?php foreach ($cat as $f): ?><tr><td><?= te($f['nombre']) ?></td><td class="num"><?= round(100 * $f['b'] / $f['n']) ?> %</td><td class="num"><?= te('%d de %d', $f['b'], $f['n']) ?></td></tr><?php endforeach ?></tbody></table><?php endif ?>
<?php if ($niveles): ?><h2><?= te('Evolución del nivel') ?></h2><table class="datos"><tbody><?php foreach ($niveles as $n): ?><tr><td><?= date('d/m/Y', strtotime($n['creado'])) ?></td><td class="nivel"><?= e($n['nivel']) ?></td></tr><?php endforeach ?></tbody></table><?php endif ?>
<?php if ($falladas): ?><h2><?= te('Palabras con más fallos') ?></h2><ul class="lista-simple"><?php foreach ($falladas as $d): ?><li><span><b lang="<?= LENGUA ?>"><?php if ($ajena): ?><?= e($d['termino']) ?><?php else: ?><a href="<?= url('mi_palabra', ['id' => $d['id']]) ?>"><?= e($d['termino']) ?></a><?php endif ?></b> <span class="es"><?= e($d['significado']) ?></span></span><small><?= te('Fallos: %d', $d['fallos']) ?></small></li><?php endforeach ?></ul><?php endif ?>
<?php if ($mal): ?><h2><?= te('Últimas preguntas falladas') ?></h2><ol class="revision"><?php foreach ($mal as $q): ?><li class="mal"><p lang="<?= LENGUA ?>"><?= e($q['enunciado']) ?></p><p><?= te('La respuesta es:') ?> <span lang="<?= LENGUA ?>"><?= e($q['solucion']) ?></span></p><?php if ($q['explicacion'] !== ''): ?><p class="explica"><?= e($q['explicacion']) ?></p><?php endif ?><p><small lang="<?= LENGUA ?>"><?= e($q['titulo']) ?></small></p></li><?php endforeach ?></ol><?php endif ?>
