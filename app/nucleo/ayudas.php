<?php
// Funciones comunes: texto seguro, traducción de la interfaz, formularios y vistas.

const NIVELES = ['A1','A1+','A2','A2+','B1','B1+','B2','B2+','C1','C1+','C2'];
const GRUPOS = ['ninos' => 'Niños', 'adolescentes' => 'Adolescentes', 'adultos' => 'Adultos'];
const TIPOS_TEXTO = ['relato' => 'Relato', 'conversacion' => 'Conversación', 'cotidiano' => 'Situación cotidiana',
    'divulgacion' => 'Divulgación científica', 'articulo' => 'Artículo', 'ensayo' => 'Ensayo',
    'negocios' => 'Negocios y economía', 'biografia' => 'Biografía', 'academico' => 'Texto académico'];
const ORIGENES = ['clasico' => 'Clásicos en su versión original', 'adaptado' => 'Clásicos adaptados', 'propio' => 'Textos actuales',
    'importado' => 'De otras fuentes', 'ia' => 'Generados con IA'];
const HABILIDADES_ACAD = ['tesis' => 'Tesis e idea central', 'seccion' => 'Función de cada sección', 'termino' => 'Vocabulario científico', 'logica' => 'Conectores lógicos', 'sintaxis' => 'Oraciones complejas',
    'pasiva' => 'Voz pasiva e impersonales', 'nominal' => 'Nominalizaciones', 'cautela' => 'Cautela (hedging)', 'evidencia' => 'Dato o interpretación', 'resumen' => 'Resumir', 'parafrasis' => 'Parafrasear', 'inferir' => 'Inferir significados'];
const HABILIDADES = ['literal' => 'Literal', 'inferencial' => 'Inferencial', 'interpretativa' => 'Interpretativa',
    'contextual' => 'Contextual', 'critica' => 'Crítica', 'lexica' => 'Léxica', 'gramatical' => 'Gramatical'] + HABILIDADES_ACAD;
const ESTADOS = ['nueva' => 'Nueva', 'aprendiendo' => 'En estudio', 'conocida' => 'Conocida'];

function e($s): string { return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

/** Traduce un texto de la interfaz. El español es la clave; idiomas/en.php tiene el inglés. */
function t(string $s, ...$v): string {
    static $dic = [];
    $i = $GLOBALS['idioma'] ?? 'es';
    if ($i !== 'es') { $dic[$i] ??= require RAIZ . "/idiomas/$i.php"; $s = $dic[$i][$s] ?? $s; }
    if ($s !== 'English' && ($c = curso('textos')[$i] ?? [])) $s = strtr($s, $c); // «inglés» pasa a ser el idioma del curso.
    return $v ? vsprintf($s, $v) : $s;
}
function te(string $s, ...$v): string { return e(t($s, ...$v)); }

function url(string $r, array $p = []): string { return 'index.php?' . http_build_query(['r' => $r] + $p); }
function ir(string $r, array $p = []): never { header('Location: ' . url($r, $p), true, 303); exit; }

function aviso(string $m, string $tipo = 'bien'): void { $_SESSION['avisos'][] = [$tipo, $m]; }

/** Lee un dato del formulario siempre como texto y con largo máximo. */
function dato(string $n, int $max = 255, string $def = ''): string {
    $v = $_POST[$n] ?? $_GET[$n] ?? $def;
    if (!is_string($v)) return $def;
    $v = str_replace(["\r\n", "\r"], "\n", $v);
    return trim(mb_substr(mb_scrub($v, 'UTF-8'), 0, $max));
}
function numero(string $n, int $def = 0): int {
    $v = $_POST[$n] ?? $_GET[$n] ?? $def;
    return is_scalar($v) ? (int) $v : $def;
}
/** Devuelve el dato solo si está en la lista permitida. */
function opcion(string $n, array $permitidas, string $def): string {
    $v = dato($n);
    return in_array($v, $permitidas, true) ? $v : $def;
}

function ficha(): string { return $_SESSION['ficha'] ??= bin2hex(random_bytes(24)); }
function campo_ficha(): string { return '<input type="hidden" name="ficha" value="' . ficha() . '">'; }
function exigir_ficha(): void {
    $f = $_POST['ficha'] ?? $_SERVER['HTTP_X_FICHA'] ?? '';
    if (!is_string($f) || !hash_equals(ficha(), $f)) error_web(403, t('La página caducó. Vuelva a cargarla e intente otra vez.'));
}

function json_salida(array $d, int $codigo = 200): never {
    http_response_code($codigo);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($d, JSON_UNESCAPED_UNICODE);
    exit;
}
function error_web(int $codigo, string $m): never {
    if (($_SERVER['HTTP_X_FICHA'] ?? '') !== '') json_salida(['error' => $m], $codigo);
    http_response_code($codigo);
    vista('error', ['titulo' => $m, 'codigo' => $codigo]);
    exit;
}
function no_existe(): never { error_web(404, t('No encontramos esa página.')); }

function vista(string $_v, array $_d = []): void {
    extract($_d, EXTR_SKIP);
    ob_start();
    require RAIZ . "/vistas/$_v.php";
    $contenido = ob_get_clean();
    require RAIZ . '/vistas/_marco.php';
}

function indice_nivel(string $n): int { $i = array_search($n, NIVELES, true); return $i === false ? 0 : $i; }
function parrafos(string $s): array {
    return array_values(array_filter(array_map('trim', preg_split('/\n\s*\n/', str_replace("\r", '', $s))), fn($p) => $p !== ''));
}
function selector(string $nombre, array $ops, string $actual, string $extra = ''): string {
    $h = "<select name=\"" . e($nombre) . "\" id=\"" . e($nombre) . "\" $extra>";
    foreach ($ops as $k => $v) $h .= '<option value="' . e($k) . '"' . ((string) $k === $actual ? ' selected' : '') . '>' . te((string) $v) . '</option>';
    return $h . '</select>';
}
function lista_niveles(): array { return array_combine(NIVELES, NIVELES); }
