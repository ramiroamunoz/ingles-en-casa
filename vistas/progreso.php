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
<svg class="grafico" viewBox="0 0 360 200" role="img" aria-label="<?= te('Minutos de estudio por semana') ?>: <?= e(implode(', ', array_map(fn($k, $v) => date('d/m', strtotime($k)) . ' ' . round($v / 60), array_keys($sem), $sem))) ?>">
<path d="M8 164h344" stroke="#CBD0D8"/><?php $x = 14; foreach ($sem as $k => $v): $m = round($v / 60); $al = $v ? max(3, round(126 * ($v / 60) / $max)) : 0; ?>
<rect x="<?= $x ?>" y="<?= 164 - $al ?>" width="30" height="<?= $al ?>" rx="3" fill="#2D518B"/><?php if ($v): ?><text x="<?= $x + 15 ?>" y="<?= 156 - $al ?>" text-anchor="middle"><?= max(1, $m) ?></text><?php endif ?><text class="eje" x="<?= $x + 15 ?>" y="184" text-anchor="middle"><?= date('d/m', strtotime($k)) ?></text><?php $x += 43; endforeach ?></svg>
<p><small><?= te('Cada barra es una semana, identificada por su lunes.') ?></small></p>
<h2><?= te('Comprensión por tipo de pregunta') ?></h2>
<?php if ($hab): $al = 34 * count($hab) + 10; ?><svg class="grafico" viewBox="0 0 360 <?= $al ?>" role="img" aria-label="<?= te('Comprensión por tipo de pregunta') ?>: <?= e(implode(', ', array_map(fn($f) => t(HABILIDADES[$f['habilidad']] ?? $f['habilidad']) . ' ' . round(100 * $f['b'] / $f['n']) . ' %', $hab))) ?>">
<?php foreach ($hab as $k => $f): $p = $f['b'] / $f['n']; $y = 10 + 34 * $k; ?><text x="10" y="<?= $y + 16 ?>"><?= te(HABILIDADES[$f['habilidad']] ?? $f['habilidad']) ?></text><rect x="104" y="<?= $y ?>" width="150" height="22" rx="3" fill="#E3EAF5"/><rect x="104" y="<?= $y ?>" width="<?= round(150 * $p) ?>" height="22" rx="3" fill="#2D518B"/><text x="260" y="<?= $y + 16 ?>"><?= round(100 * $p) ?> %, <?= te('%d de %d', $f['b'], $f['n']) ?></text><?php endforeach ?></svg>
<p><small><?= te('De menor a mayor porcentaje de aciertos. Con pocas respuestas, el dato es solo orientativo.') ?></small></p>
<?php else: ?><p><?= te('Aparecerá cuando responda las preguntas de una lectura.') ?></p><?php endif ?>
<?php if ($acad): ?><h2><?= te('Lectura académica') ?></h2><p><?= te('Lecturas académicas terminadas: %d.', $nacad) ?></p><table class="datos"><tbody><?php foreach ($acad as $f): ?><tr><td><?= te(HABILIDADES[$f['habilidad']] ?? $f['habilidad']) ?></td><td class="num"><?= round(100 * $f['b'] / $f['n']) ?> %</td><td class="num"><?= te('%d de %d', $f['b'], $f['n']) ?></td></tr><?php endforeach ?></tbody></table><?php endif ?>
<?php if ($cat): ?><h2><?= te('Práctica por categoría') ?></h2><table class="datos"><tbody><?php foreach ($cat as $f): ?><tr><td><?= te($f['nombre']) ?></td><td class="num"><?= round(100 * $f['b'] / $f['n']) ?> %</td><td class="num"><?= te('%d de %d', $f['b'], $f['n']) ?></td></tr><?php endforeach ?></tbody></table><?php endif ?>
<?php if ($niveles): ?><h2><?= te('Evolución del nivel') ?></h2><table class="datos"><tbody><?php foreach ($niveles as $n): ?><tr><td><?= date('d/m/Y', strtotime($n['creado'])) ?></td><td class="nivel"><?= e($n['nivel']) ?></td></tr><?php endforeach ?></tbody></table><?php endif ?>
<?php if ($falladas): ?><h2><?= te('Palabras con más fallos') ?></h2><ul class="lista-simple"><?php foreach ($falladas as $d): ?><li><span><b lang="en"><?php if ($ajena): ?><?= e($d['termino']) ?><?php else: ?><a href="<?= url('mi_palabra', ['id' => $d['id']]) ?>"><?= e($d['termino']) ?></a><?php endif ?></b> <span class="es"><?= e($d['significado']) ?></span></span><small><?= te('Fallos: %d', $d['fallos']) ?></small></li><?php endforeach ?></ul><?php endif ?>
<?php if ($mal): ?><h2><?= te('Últimas preguntas falladas') ?></h2><ol class="revision"><?php foreach ($mal as $q): ?><li class="mal"><p lang="en"><?= e($q['enunciado']) ?></p><p><?= te('La respuesta es:') ?> <span lang="en"><?= e($q['solucion']) ?></span></p><?php if ($q['explicacion'] !== ''): ?><p class="explica"><?= e($q['explicacion']) ?></p><?php endif ?><p><small lang="en"><?= e($q['titulo']) ?></small></p></li><?php endforeach ?></ol><?php endif ?>
