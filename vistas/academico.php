<h1><?= te('Lectura académica') ?></h1>
<p><?= te('Textos académicos en inglés con vocabulario especializado, oraciones analizadas y ejercicios sobre cómo se construye un argumento.') ?></p>
<p class="acciones"><a class="boton" href="<?= url('documento') ?>"><?= te('Agregar un documento') ?></a> <a href="<?= url('academico_diccionario') ?>"><?= te('Diccionario académico') ?></a> <?php if (puede('configurar')): ?><a href="<?= url('configuracion', ['seccion' => 'academico']) ?>"><?= te('Configurar') ?></a><?php endif ?></p>
<?php if ($mios): ?><h2><?= te('Mis documentos') ?></h2><ul class="textos"><?php foreach ($mios as $x) require RAIZ . '/vistas/_fila_academica.php' ?></ul><?php endif ?>
<h2><?= te('Lecturas incluidas') ?></h2>
<details<?= $filtra ? ' open' : '' ?>><summary><?= te('Buscar y filtrar') ?></summary><form class="filtros" method="get"><input type="hidden" name="r" value="academico">
<div><label for="q"><?= te('Título o autor') ?></label><input type="search" id="q" name="q" value="<?= e($f['q']) ?>"></div>
<div><label for="disciplina"><?= te('Disciplina') ?></label><?= selector('disciplina', ['0' => 'Todas'] + $disciplinas, (string) $f['disciplina']) ?></div>
<div><label for="doc"><?= te('Tipo de documento') ?></label><?= selector('doc', ['' => 'Todos'] + DOCUMENTOS, $f['doc']) ?></div>
<div><label for="escalon"><?= te('Clase de texto') ?></label><?= selector('escalon', ['' => 'Todas'] + ESCALONES, $f['escalon']) ?></div><button><?= te('Filtrar') ?></button></form></details>
<?php if ($comunes): ?><ul class="textos"><?php foreach ($comunes as $x) require RAIZ . '/vistas/_fila_academica.php' ?></ul><?php else: ?><p><?= te('Ninguna lectura coincide.') ?><?php if ($filtra): ?> <a href="<?= url('academico') ?>"><?= te('Quitar los filtros') ?></a><?php endif ?></p><?php endif ?>
<?php if (!$filtra && $total > count($comunes) + count($mios)): ?><p><small><?= te('Hay %d lecturas más que su configuración no incluye.', $total - count($comunes) - count($mios)) ?></small></p><?php endif ?>
