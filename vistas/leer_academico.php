<?php $tr = config('acad_traduccion'); $mio = (bool) $x['propietario_id']; $corte = -1; ?>
<div class="lector academico" data-texto="<?= (int) $x['id'] ?>">
<article>
  <p><a href="<?= url('academico') ?>"><?= te('Volver a Lectura académica') ?></a></p>
  <h1 class="titulo-en" lang="<?= LENGUA ?>"><?= e($x['titulo']) ?></h1>
  <?php if ($x['autor'] !== ''): ?><p class="autor"><?= e($x['autor']) ?></p><?php endif ?>
  <p class="datos-texto"><span class="nivel"><?= e($x['nivel']) ?></span> <?= te(DOCUMENTOS[$x['doc']] ?? 'Texto académico') ?><?= $x['disciplina'] ? ', ' . e(mb_strtolower(t($x['disciplina']))) : '' ?>, <?= te('%d palabras.', $x['palabras']) ?>
  <?php if ($mio): ?><a href="<?= url('documento', ['id' => $x['id']]) ?>"><?= te('Editar documento') ?></a><?php elseif (puede_editar_contenido($x)): ?><a href="<?= url('texto', ['id' => $x['id']]) ?>"><?= te('Editar este texto') ?></a><?php endif ?></p>
  <?php require RAIZ . '/vistas/_tamano.php' ?>
  <?php if ($mio): ?><p class="ayuda"><?= te('Solo usted ve este documento. El texto es el original; los subrayados, los ejercicios y las explicaciones los añade la aplicación con reglas y pueden contener algún error.') ?></p><?php endif ?>
  <?php if ($partes > 1): ?><p><b><?= te('Parte %d de %d', $parte, $partes) ?></b></p><?php endif ?>
  <?php if ($resumen): ?><div class="marcas" hidden><p id="r_marcas"><?= te('Resaltar en el texto') ?></p><div role="group" aria-labelledby="r_marcas"><?php foreach (MARCAS as $k => [$n]): if (empty($resumen[$k])) continue; ?><button type="button" data-marca="<?= $k ?>" aria-pressed="false"><?= te($n) ?> <span><?= array_sum($resumen[$k]) ?></span></button><?php endforeach ?></div>
  <?php foreach (MARCAS as $k => [$n, $ay]): if (empty($resumen[$k])) continue; arsort($resumen[$k]); ?><div class="usos" data-ayuda="<?= $k ?>" hidden><p><?= te($ay) ?></p><p lang="<?= LENGUA ?>"><?= e(implode(', ', array_slice(array_keys($resumen[$k]), 0, 14))) ?></p></div><?php endforeach ?></div><?php endif ?>
  <?php foreach ($parrafos as $i => $p): if (str_starts_with($p, '## ')): ?><h2 class="titulo-en" lang="<?= LENGUA ?>"><?= e(substr($p, 3)) ?></h2><?php continue; endif ?>
  <div class="parrafo"><p lang="<?= LENGUA ?>"><?= pintar_parrafo($p, $entradas, $marcas[$i] ?? [], 0) ?></p>
    <div class="herramientas"><?= boton_voz($p, t('Escuchar')) ?>
    <?php if ($tr === 'demanda' && isset($es[$i])): ?><details class="traduccion"><summary><?= te('Traducir este párrafo') ?></summary><p lang="es"><?= e($es[$i]) ?></p></details>
    <?php elseif ($tr === 'siempre' && isset($es[$i])): ?><p class="traduccion" lang="es"><?= e($es[$i]) ?></p><?php endif ?></div></div>
  <?php endforeach ?>
  <?php if ($partes > 1): ?><p class="acciones"><?php if ($parte > 1): ?><a href="<?= url('leer', ['id' => $x['id'], 'parte' => $parte - 1]) ?>"><?= te('Parte anterior') ?></a><?php endif ?> <?php if ($parte < $partes): ?><a class="boton" href="<?= url('leer', ['id' => $x['id'], 'parte' => $parte + 1]) ?>"><?= te('Parte siguiente') ?></a><?php endif ?></p><?php endif ?>
  <?php if ($nuevas): ?><h2><?= te('Palabras poco comunes en esta parte') ?></h2><p><?= te('No están en su diccionario. Tóquelas para anotar su significado.') ?></p><p class="nuevas" lang="<?= LENGUA ?>"><?php foreach ($nuevas as $w => $n): ?><span class="w"><?= e($w) ?></span> <?php endforeach ?></p><?php endif ?>
  <?php if ($oraciones): ?><section class="oraciones"><h2><?= te('Oraciones por dentro') ?></h2><?php foreach ($oraciones as $o): ?>
  <details><summary lang="<?= LENGUA ?>"><?= e(implode(' ', array_column(array_filter($o['partes'], fn($p) => !$p[3]), 1))) ?></summary>
    <ul><?php foreach ($o['partes'] as [$pap, $fr, $exp, $sub]): ?><li class="p-<?= $pap ?><?= $sub ? ' dentro' : '' ?>"><small><?= te(PAPELES[$pap]) ?></small><span lang="<?= LENGUA ?>"><?= e($fr) ?></span><?php if ($completo && $exp !== '' && config('acad_profundidad') === 'amplia'): ?><em><?= e($exp) ?></em><?php endif ?></li><?php endforeach ?></ul>
    <?php if ($tr !== 'nunca' && $o['traduccion'] !== ''): ?><p class="es" lang="es"><?= e($o['traduccion']) ?></p><?php endif ?>
    <?php if ($completo): ?><?php if ($o['literal'] !== '' && $tr !== 'nunca'): ?><p><?= te('Traducción literal, incorrecta:') ?> <span class="tacha" lang="es"><?= e($o['literal']) ?></span></p><?php endif ?><?php if ($o['explicacion'] !== ''): ?><p><?= e($o['explicacion']) ?></p><?php endif ?><?php endif ?></details><?php endforeach ?></section><?php endif ?>
  <?php if (in_array($x['origen'], ['clasico', 'importado'], true) && !$mio): ?><p class="fuente"><?= te('Fragmentos literales del original. La marca […] indica un corte; la división en párrafos y algunos subtítulos son de esta edición.') ?></p><?php endif ?>
  <?php if ($x['licencia'] || $x['referencia']): ?><p class="fuente"><?= e(implode('. ', array_filter([$x['referencia'], $x['licencia']], fn($s) => (string) $s !== ''))) ?></p><?php endif ?>
  <?php if ((string) $x['bibliografia'] !== '' && $parte === $partes): ?><details><summary><?= te('Referencias del documento') ?></summary><div class="bibliografia" lang="<?= LENGUA ?>"><?= e($x['bibliografia']) ?></div></details><?php endif ?>
</article>
<?php require RAIZ . '/vistas/_glosa.php' ?>
<?php if ($parte === $partes): ?><?php require RAIZ . '/vistas/_preguntas.php' ?><?php endif ?>
</div>
<?php if ($mio && $parte === $partes): ?><form method="post" action="<?= url('documento_accion') ?>" data-confirmar="<?= te('Se reemplazarán los ejercicios que creó la aplicación. ¿Continuar?') ?>"><?= campo_ficha() ?><input type="hidden" name="id" value="<?= (int) $x['id'] ?>"><button class="texto" name="accion" value="ejercicios"><?= te('Crear otros ejercicios') ?></button></form><?php endif ?>
