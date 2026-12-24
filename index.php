<?php
// Entrada única. Cada ruta declara quién puede usarla; lo que no está en la lista no existe.
define('RAIZ', __DIR__);
if (!is_file(RAIZ . '/config.php')) { header('Location: instalar.php'); exit; }
require RAIZ . '/app/nucleo/arranque.php';

$rutas = [
  // ruta => [controlador, permiso, método]
  'entrar' => ['cuentas', 'publico', 'GET'],            'entrar_ok' => ['cuentas', 'publico', 'POST'],
  'salir' => ['cuentas', 'sesion', 'POST'],
  'cuenta' => ['cuentas', 'sesion', 'GET'],             'cuenta_guardar' => ['cuentas', 'sesion', 'POST'],
  'usuarios' => ['cuentas', 'admin', 'GET'],            'usuario' => ['cuentas', 'admin', 'GET'],
  'usuario_guardar' => ['cuentas', 'admin', 'POST'],
  'inicio' => ['estudio', 'sesion', 'GET'],             'lecturas' => ['estudio', 'sesion', 'GET'],
  'leer' => ['estudio', 'sesion', 'GET'],               'palabra' => ['estudio', 'sesion', 'POST'],
  'comprobar' => ['estudio', 'sesion', 'POST'],         'terminar' => ['estudio', 'sesion', 'POST'],
  'resultado' => ['estudio', 'sesion', 'GET'],
  'diagnostico' => ['estudio', 'sesion', 'GET'],        'diagnostico_ok' => ['estudio', 'sesion', 'POST'],
  'diccionario' => ['diccionario', 'sesion', 'GET'],    'palabra_guardar' => ['diccionario', 'sesion', 'POST'],
  'palabra_estado' => ['diccionario', 'sesion', 'POST'],'palabra_quitar' => ['diccionario', 'sesion', 'POST'],
  'mi_palabra' => ['diccionario', 'sesion', 'GET'],     'mi_palabra_guardar' => ['diccionario', 'sesion', 'POST'],
  'coleccion' => ['diccionario', 'sesion', 'POST'],
  'repaso' => ['repaso', 'sesion', 'GET'],              'repaso_iniciar' => ['repaso', 'sesion', 'POST'],
  'estudiar_nuevas' => ['repaso', 'sesion', 'POST'],    'repasar' => ['repaso', 'sesion', 'GET'],
  'repaso_responder' => ['repaso', 'sesion', 'POST'],   'repaso_seguir' => ['repaso', 'sesion', 'POST'],
  'repaso_fin' => ['repaso', 'sesion', 'GET'],          'progreso' => ['progreso', 'sesion', 'GET'],
  'fichas' => ['fichas', 'sesion', 'GET'],              'ficha' => ['fichas', 'sesion', 'GET'],
  'sesiones' => ['sesion', 'sesion', 'GET'],            'sesion_crear' => ['sesion', 'sesion', 'POST'],
  'sesion' => ['sesion', 'sesion', 'GET'],              'sesion_paso' => ['sesion', 'sesion', 'POST'],
  'sesion_cerrar' => ['sesion', 'sesion', 'POST'],      'plantilla_borrar' => ['sesion', 'sesion', 'POST'],
  'practicar' => ['sesion', 'sesion', 'GET'],           'practica_iniciar' => ['sesion', 'sesion', 'POST'],
  'practica' => ['sesion', 'sesion', 'GET'],
  'personal_exportar' => ['intercambio', 'sesion', 'GET'], 'personal_importar' => ['intercambio', 'sesion', 'POST'],
  'intercambio' => ['intercambio', 'editor', 'GET'],    'exportar' => ['intercambio', 'editor', 'GET'],
  'importar' => ['intercambio', 'editor', 'POST'],
  'copias' => ['copias', 'admin', 'GET'],               'copia_crear' => ['copias', 'admin', 'POST'],
  'copia_bajar' => ['copias', 'admin', 'GET'],          'copia_restaurar' => ['copias', 'admin', 'POST'],
  'ejercicios' => ['contenidos', 'editor', 'GET'],      'categoria_guardar' => ['contenidos', 'editor', 'POST'],
  'texto_duplicar' => ['contenidos', 'editor', 'POST'], 'pregunta_mover' => ['contenidos', 'editor', 'POST'],
  'academico' => ['academico', 'sesion', 'GET'],        'academico_diccionario' => ['academico', 'sesion', 'GET'],
  'documento' => ['academico', 'sesion', 'GET'],        'documento_guardar' => ['academico', 'sesion', 'POST'],
  'documento_accion' => ['academico', 'sesion', 'POST'],
  'disciplinas' => ['academico', 'editor', 'GET'],      'disciplina_guardar' => ['academico', 'editor', 'POST'],
  'configuracion' => ['configuracion', 'sesion', 'GET'],'config_guardar' => ['configuracion', 'sesion', 'POST'],
  'perfil' => ['configuracion', 'sesion', 'POST'],
  'contenidos' => ['contenidos', 'editor', 'GET'],      'texto' => ['contenidos', 'editor', 'GET'],
  'texto_guardar' => ['contenidos', 'editor', 'POST'],  'texto_estado' => ['contenidos', 'editor', 'POST'],
  'texto_palabra' => ['contenidos', 'editor', 'POST'],  'pregunta' => ['contenidos', 'editor', 'GET'],
  'pregunta_guardar' => ['contenidos', 'editor', 'POST'],'pregunta_borrar' => ['contenidos', 'editor', 'POST'],
  'palabras' => ['contenidos', 'editor', 'GET'],        'entrada' => ['contenidos', 'editor', 'GET'],
  'entrada_guardar' => ['contenidos', 'editor', 'POST'],'temas' => ['contenidos', 'editor', 'GET'],
  'tema_guardar' => ['contenidos', 'editor', 'POST'],
];

$r = is_string($_GET['r'] ?? null) ? $_GET['r'] : 'inicio';
if (!isset($rutas[$r])) { if (!yo()) ir('entrar'); no_existe(); }
[$control, $permiso, $metodo] = $rutas[$r];
if ($_SERVER['REQUEST_METHOD'] !== $metodo && !($metodo === 'GET' && $_SERVER['REQUEST_METHOD'] === 'HEAD')) ir('inicio');
if (!puede($permiso)) { if (yo()) no_existe(); if (($_SERVER['HTTP_X_FICHA'] ?? '') !== '') json_salida(['error' => t('Su sesión terminó. Vuelva a entrar.')], 401); ir('entrar'); }
if ($metodo === 'POST') exigir_ficha();
require RAIZ . "/app/controladores/$control.php";
("ruta_$r")();
