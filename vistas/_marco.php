<?php $u = yo(); $r = is_string($_GET['r'] ?? null) ? $_GET['r'] : 'inicio'; $nino = es_nino();
$menu = $u ? ['inicio' => ['Inicio', ['inicio', 'resultado', 'diagnostico', '']], 'lecturas' => ['Leer', ['lecturas', 'leer']], 'repaso' => ['Repasar', ['repaso', 'repasar', 'repaso_fin']], 'diccionario' => ['Diccionario', ['diccionario', 'mi_palabra']]] : [];
$mas = [];
if ($u) {
    if (!$nino) $mas += ['sesiones' => 'Sesión de estudio', 'practicar' => 'Práctica'];
    if (!$nino) $mas += ['fichas' => 'Phrasal verbs', 'fichas&modulo=expresiones' => 'Frases y expresiones'];
    if (academico_activo()) $mas['academico'] = 'Lectura académica';
    $mas['progreso'] = 'Mi progreso';
    if (puede('configurar')) $mas['configuracion'] = 'Configuración';
    if (!$nino) $mas['diagnostico'] = 'Prueba de nivel';
    if (puede('editor')) $mas += ['contenidos' => 'Contenidos', 'palabras' => 'Vocabulario', 'temas' => 'Temas', 'disciplinas' => 'Disciplinas', 'ejercicios' => 'Ejercicios', 'intercambio' => 'Importar y exportar'];
    if (puede('admin')) $mas['usuarios'] = 'Personas';
    if (puede('admin') && (int) $u['espacio_id'] === 1) $mas['copias'] = 'Copias de seguridad';
    $mas['cuenta'] = 'Mi cuenta';
} ?>
<!doctype html>
<html lang="<?= e($GLOBALS['idioma'] ?? 'es') ?>">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($titulo ?? '') ?> | <?= e($u['espacio'] ?? t('Aprender inglés')) ?></title>
<meta name="robots" content="noindex">
<meta name="theme-color" content="#2D518B">
<link rel="icon" href="recursos/icono.svg" type="image/svg+xml">
<link rel="stylesheet" href="recursos/estilo.css?v=<?= VERSION ?>">
<script src="recursos/app.js?v=<?= VERSION ?>" defer></script>
</head>
<body class="<?= $nino ? 'ninos' : '' ?> <?= $u ? 'letra-' . e(config('letra')) . ' lee-' . e(config('fuente') === 'auto' ? ($nino ? 'andika' : 'literata') : config('fuente')) . ' app-' . e(config('fuente_app')) : 'fuera' ?>" data-ficha="<?= ficha() ?>" data-lengua="<?= LENGUA ?>"
 <?php if ($u): ?>data-acento="<?= e(config('acento')) ?>" data-velocidad="<?= e(config('velocidad')) ?>"<?php endif ?>>
<a class="saltar" href="#principal"><?= te('Ir al contenido') ?></a>
<?php if ($u): ?>
<header class="cabecera">
  <a class="marca" href="<?= url('inicio') ?>"><?= e($u['espacio']) ?></a>
  <nav class="menu" aria-label="<?= te('Principal') ?>">
    <?php foreach ($menu as $k => [$n, $act]): ?><a href="<?= url($k) ?>"<?= in_array($r, $act, true) ? ' aria-current="page"' : '' ?>><?= icono($k) ?><span><?= te($n) ?></span></a><?php endforeach ?>
    <details class="mas"><summary<?= isset($mas[$r]) || in_array($r, ['ficha', 'sesion', 'practica', 'academico_diccionario', 'documento'], true) ? ' class="activo"' : '' ?>><?= icono('mas') ?><span><?= te('Más') ?></span></summary>
      <div class="mas-lista">
        <p><?= e($u['nombre']) ?></p>
        <?php foreach ($mas as $k => $n): ?><a href="index.php?r=<?= e($k) ?>"<?= $r . ($r === 'fichas' && ($_GET['modulo'] ?? '') === 'expresiones' ? '&modulo=expresiones' : '') === $k ? ' aria-current="page"' : '' ?>><?= te($n) ?></a><?php endforeach ?>
        <form method="post" action="<?= url('salir') ?>"><?= campo_ficha() ?><button class="texto"><?= te('Salir') ?></button></form>
      </div></details>
  </nav>
</header>
<?php endif ?>
<main id="principal" tabindex="-1">
<?php foreach ($_SESSION['avisos'] ?? [] as [$tipo, $m]): ?><p class="aviso <?= e($tipo) ?>" role="<?= $tipo === 'mal' ? 'alert' : 'status' ?>"><?= e($m) ?></p><?php endforeach; unset($_SESSION['avisos']) ?>
<?= $contenido ?>
</main>
</body></html>
