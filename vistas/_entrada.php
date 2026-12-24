<?php if ($n['ipa'] && config('ipa')): ?><p><span class="ipa">/<?= e($n['ipa']) ?>/</span> <?= e($n['clase']) ?>, <?= e($n['nivel']) ?></p><?php endif ?>
<?php foreach ($n['acepciones'] as $a): ?><p><b class="es" lang="es"><?= e($a['significado']) ?></b><?= $a['contexto'] ? '. ' . e($a['contexto']) : '' ?></p>
<?php foreach ($a['ejemplos'] as $j): ?><p class="ejemplo"><span lang="<?= LENGUA ?>"><?= e($j['ingles']) ?></span> <?= boton_voz($j['ingles']) ?><br><span lang="es" class="es"><?= e($j['espanol']) ?></span></p><?php endforeach ?><?php endforeach ?>
<?php if ($n['sinonimos']): ?><p><?= te('Sinónimos') ?>: <span lang="<?= LENGUA ?>"><?= e($n['sinonimos']) ?></span></p><?php endif ?>
<?php if ($n['antonimos']): ?><p><?= te('Antónimos') ?>: <span lang="<?= LENGUA ?>"><?= e($n['antonimos']) ?></span></p><?php endif ?>
<?php if ($n['funcion'] !== ''): ?><p><?= te('Función en el texto:') ?> <?= e($n['funcion']) ?>.</p><?php endif ?>
<?php if ($n['nota']): ?><p><?= e($n['nota']) ?></p><?php endif ?>
