<li<?= $x['portada'] !== '' ? ' class="con-portada"' : '' ?>><?= portada($x['portada'], 'miniatura') ?><a class="titulo-en" lang="<?= LENGUA ?>" href="<?= url('leer', ['id' => $x['id']]) ?>"><?= e($x['titulo']) ?></a>
  <span class="nivel"><?= e($x['nivel']) ?></span>
  <p><?php if ($x['autor'] !== ''): ?><?= $x['origen'] === 'adaptado' ? te('Adaptado de %s.', $x['autor']) : e($x['autor']) . '.' ?> <?php endif ?><?= te(TIPOS_TEXTO[$x['tipo']] ?? $x['tipo']) ?><?= $x['tema'] ? ', ' . e(mb_strtolower($x['tema'])) : '' ?>. <?= te('%d palabras.', $x['palabras']) ?>
  <?php if ($x['claves']): ?><?= te('Conoce %d de %d palabras clave.', $x['conocidas'], $x['claves']) ?><?php endif ?>
  <?php if ($x['veces']): ?><b><?= $x['mejor'] !== null ? te('Leída: %d %% de aciertos.', $x['mejor']) : te('Leída.') ?></b><?php endif ?></p></li>
