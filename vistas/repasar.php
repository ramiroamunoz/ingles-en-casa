<?php $hecho = isset($item['n']); $d = $item['d']; $tot = count($s['cola']); ?>
<div class="repasar"><div class="avance"><progress value="<?= $i + ($hecho ? 1 : 0) ?>" max="<?= $tot ?>" aria-label="<?= te('Avance') ?>"></progress><span><?= te('%d de %d', $i + 1, $tot) ?></span></div>
<?php if (!$hecho): ?>
<form id="repasar" method="post" action="<?= url('repaso_responder') ?>"><?= campo_ficha() ?><input type="hidden" name="s" value="<?= (int) $s['id'] ?>"><input type="hidden" name="i" value="<?= $i ?>"><input type="hidden" name="segundos" value="0">
<div class="tarjeta-repaso"><?php if (!empty($d['otra'])): ?><p><small><?= te('Otra vez, porque antes falló.') ?></small></p><?php endif ?><?= $mod['mostrar']($d) ?></div>
<?php if (empty($mod['propio_boton'])): ?><button class="principal"><?= te('Comprobar') ?></button><?php endif ?></form>
<?php else: $bien = !in_array(false, $item['n'], true); ?>
<div class="tarjeta-repaso">
<p class="veredicto <?= $bien ? 'bien' : 'mal' ?>" role="status"><b><?= $item['m'] === 'recordar' ? ($bien ? te('Bien recordada.') : te('La verá de nuevo pronto.')) : ($item['m'] === 'errores' ? ($bien ? te('Acertó.') : te('Su respuesta no es correcta.')) : ($bien ? te('Correcto.') : te('No es correcto.'))) ?></b></p>
<?php if ($item['m'] === 'asociar'): ?><ul class="lista-simple"><?php foreach ($d['pares'] as $x): ?><li><span><b lang="<?= LENGUA ?>"><?= e($x['t']) ?></b> <span class="es"><?= e($x['s']) ?></span></span><?= $item['n'][$x['p']] ? '<span class="acierto">' . te('Correcto.') . '</span>' : '<span class="es">' . te('No es correcto.') . '</span>' ?></li><?php endforeach ?></ul>
<?php elseif ($item['m'] === 'errores'): ?><?php if (!$d['buena']): ?><p lang="<?= LENGUA ?>" class="tacha"><?= e($d['frase']) ?></p><?php endif ?><p class="pista-en" lang="<?= LENGUA ?>"><?= e($d['solucion']) ?> <?= boton_voz($d['solucion']) ?></p><p><?= $d['buena'] ? te('La oración era correcta.') . ' ' : '' ?><?= e($d['explicacion']) ?></p>
<?php elseif ($item['m'] === 'completar'): $f = str_replace('___', $d['solucion'], $d['frase']); ?><?php if (!$bien): ?><p><?= te('Respuesta dada:') ?> <span lang="<?= LENGUA ?>"><?= e($item['r']) ?></span></p><?php endif ?><p class="pista-en" lang="<?= LENGUA ?>"><?= e($f) ?> <?= boton_voz($f) ?></p><p class="es" lang="es"><?= e($d['es']) ?></p>
<?php else: $t = $item['m'] === 'escribir' ? $d['solucion'] : $d['termino']; $es = $item['m'] === 'escribir' ? $d['es'] : $d['solucion']; ?><?php if (!$bien && $item['m'] === 'escribir'): ?><p><?= te('Respuesta dada:') ?> <span lang="<?= LENGUA ?>"><?= e($item['r']) ?></span></p><?php endif ?><p class="pista-en" lang="<?= LENGUA ?>"><?= e($t) ?> <?= boton_voz($t) ?></p><p class="es" lang="es"><?= e($es) ?></p><?php endif ?>
</div>
<form method="post" action="<?= url('repaso_seguir') ?>"><?= campo_ficha() ?><input type="hidden" name="s" value="<?= (int) $s['id'] ?>"><input type="hidden" name="i" value="<?= $i ?>"><button class="principal" data-foco><?= $i + 1 < $tot ? te('Siguiente') : te('Terminar') ?></button></form>
<?php endif ?></div>
