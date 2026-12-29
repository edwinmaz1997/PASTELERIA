<?php
/* Arranque común: configuración, base de datos, sesión y utilidades. */
define('APP', 1);
define('ROOT', dirname(__DIR__));
error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');
if (is_dir(ROOT . '/uploads/private')) ini_set('error_log', ROOT . '/uploads/private/errores.log'); // fuera del alcance del público
date_default_timezone_set('America/Guatemala');
mb_internal_encoding('UTF-8');

$CFG = is_file(ROOT . '/config/config.local.php') ? require ROOT . '/config/config.local.php' : null;
if (!$CFG && !defined('INSTALLING')) { header('Location: install.php'); exit; }

$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
session_name('possid');
session_set_cookie_params(['lifetime' => 60 * 60 * 24 * 14, 'path' => base_path(), 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax']);
ini_set('session.gc_maxlifetime', (string)(60 * 60 * 24 * 14));
ini_set('session.use_strict_mode', '1');
/* Sesiones en carpeta propia: el hosting compartido borra las suyas a los pocos minutos */
upload_dirs(); $sd = ROOT . '/uploads/private/sesiones'; if (!is_dir($sd)) @mkdir($sd, 0700); if (is_writable($sd)) { session_save_path($sd); ini_set('session.gc_probability', '1'); ini_set('session.gc_divisor', '200'); }
session_start();
define('NONCE', bin2hex(random_bytes(12)));
header_remove('X-Powered-By');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: same-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()');
/* Solo corren los scripts propios: si alguien lograra meter código en un texto, el navegador no lo ejecuta */
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'nonce-" . NONCE . "'; style-src 'self' 'unsafe-inline'; img-src 'self' data: blob:; font-src 'self'; connect-src 'self'; object-src 'none'; base-uri 'none'; form-action 'self'; frame-ancestors 'self'");

set_exception_handler(function ($e) {
    if (!$e instanceof UserError) error_log($e); $GLOBALS['PUSHQ'] = []; // lo que se deshizo no se avisa
    http_response_code($e instanceof UserError ? 400 : 500);
    $msg = $e instanceof UserError ? $e->getMessage() : 'Ocurrió un error inesperado. Intenta de nuevo.';
    if (defined('JSON_API')) { header('Content-Type: application/json; charset=utf-8'); echo json_encode(['ok' => false, 'error' => $msg], JSON_UNESCAPED_UNICODE); exit; }
    echo '<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width"><body style="font-family:sans-serif;padding:40px;text-align:center"><h2>' . h($msg) . '</h2><p><a href="index.php">Ir al inicio</a></p>';
    exit;
});

class UserError extends Exception {}
function fail($m) { throw new UserError($m); }

/* ---------- Base de datos ---------- */
function db_connect($c) {
    $pdo = new PDO("mysql:host={$c['host']};dbname={$c['name']};charset=utf8mb4", $c['user'], $c['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $pdo->exec("SET time_zone='-06:00', sql_mode='STRICT_TRANS_TABLES,NO_ENGINE_SUBSTITUTION', NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");
    return $pdo;
}
function db() { static $p; global $CFG; if (!$p) $p = db_connect($CFG['db']); return $p; }
function q($sql, $a = []) { $s = db()->prepare($sql); $s->execute($a); return $s; }
function rows($sql, $a = []) { return q($sql, $a)->fetchAll(); }
function row($sql, $a = []) { $r = q($sql, $a)->fetch(); return $r ?: null; }
function val($sql, $a = []) { return q($sql, $a)->fetchColumn(); }
function ins($t, $d) {
    q("INSERT INTO `$t` (`" . implode('`,`', array_keys($d)) . '`) VALUES (' . implode(',', array_fill(0, count($d), '?')) . ')', array_values($d));
    return (int)db()->lastInsertId();
}
/* Actualiza una fila del negocio actual ($bid null = tablas de plataforma) */
function upd($t, $d, $id, $bid = null) {
    $a = array_values($d); $a[] = $id; $w = 'id=?';
    if ($bid !== null) { $w .= ' AND business_id=?'; $a[] = $bid; }
    return q("UPDATE `$t` SET `" . implode('`=?,`', array_keys($d)) . "`=? WHERE $w", $a)->rowCount();
}
function tx($fn) {
    if (db()->inTransaction()) return $fn();
    db()->beginTransaction();
    try { $r = $fn(); db()->commit(); return $r; }
    catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); throw $e; }
}

/* ---------- Utilidades ---------- */
function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function base_path() { $d = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')); return rtrim($d, '/') . '/'; }
function base_url() { global $https; return ($https ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? 'localhost') . base_path(); }
function url($p, $q = []) { return 'index.php?' . http_build_query(['p' => $p] + $q); }
function go($u) { header('Location: ' . $u); exit; }
function p($k, $d = '') { $v = $_POST[$k] ?? $d; return is_string($v) ? trim($v) : $v; }
function g($k, $d = '') { $v = $_GET[$k] ?? $d; return is_string($v) ? trim($v) : $d; }
function cut($s, $n) { return mb_substr(trim((string)$s), 0, $n); }
/* Dinero en centavos para no arrastrar errores de punto flotante */
function cents($v) { return (int)round(((float)str_replace(',', '', (string)$v)) * 100); }
function dec($c) { return number_format($c / 100, 2, '.', ''); }
function num($v, $min = 0, $max = 99999999) { $f = (float)str_replace(',', '', (string)$v); if (!is_finite($f) || $f < $min || $f > $max) fail('Revisa los números ingresados.'); return $f; }
function money($v) { global $B; $v = round((float)$v, 2); return ($v < 0 ? '-' : '') . ($B['currency'] ?? pset('currency', 'Q')) . number_format(abs($v), 2); }
function qty($v) { return rtrim(rtrim(number_format((float)$v, 2, '.', ''), '0'), '.'); }
function dt($s) { return $s ? date('d/m/Y H:i', strtotime($s)) : ''; }
function d($s) { return $s ? date('d/m/Y', strtotime($s)) : ''; }
function vdate($s, $def = null) { $x = DateTime::createFromFormat('!Y-m-d', (string)$s); return $x && $x->format('Y-m-d') === $s ? $s : ($def ?? date('Y-m-d')); }
/* Clave corta para enlaces: sin letras que se confundan (0 o, 1 i l). 31^10 combinaciones. */
function short_code($n = 10) { $a = '23456789abcdefghjkmnpqrstuvwxyz'; $s = ''; while ($n--) $s .= $a[random_int(0, 30)]; return $s; }
function slug($s, $n = 40) { $s = strtr(mb_strtolower((string)$s), ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n']); $s = trim(preg_replace('/[^a-z0-9]+/', '-', $s), '-'); if (strlen($s) > $n) { $s = substr($s, 0, $n + 1); $s = strrpos($s, '-') ? substr($s, 0, strrpos($s, '-')) : substr($s, 0, $n); } return $s; }
function token($n = 16) { return bin2hex(random_bytes($n)); }
function hexcolor($s, $def) { return preg_match('/^#[0-9a-fA-F]{6}$/', (string)$s) ? strtolower($s) : $def; }
function lum($hex) { $l = 0; foreach ([[1, .2126], [3, .7152], [5, .0722]] as $x) { $c = hexdec(substr($hex, $x[0], 2)) / 255; $l += $x[1] * ($c <= .03928 ? $c / 12.92 : pow(($c + .055) / 1.055, 2.4)); } return $l; }
function on_color($hex) { return lum($hex) > .36 ? '#1b2433' : '#ffffff'; }
/* Versión del color con contraste suficiente para usarse como texto sobre blanco */
function ink_color($hex) { for ($i = 0; $i < 12 && 1.05 / (lum($hex) + .05) < 4.6; $i++) { $o = '#'; foreach ([1, 3, 5] as $k) $o .= sprintf('%02x', (int)(hexdec(substr($hex, $k, 2)) * .88)); $hex = $o; } return $hex; }
function flash($m, $t = 'ok') { $_SESSION['flash'][] = [$t, $m]; }
function out($d) { header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store'); echo json_encode($d + ['ok' => true], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG); exit; }
function js($d) { return json_encode($d, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); }

function csrf() { if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = token(); return $_SESSION['csrf']; }
function csrf_field() { return '<input type="hidden" name="_t" value="' . csrf() . '">'; }
function csrf_check() {
    $t = $_POST['_t'] ?? ($_SERVER['HTTP_X_CSRF'] ?? '');
    if (!is_string($t) || !hash_equals(csrf(), $t)) fail('La página venció. Recárgala e intenta de nuevo.');
}

/* Ajustes de la plataforma */
function pset($k, $def = '') {
    static $s = null;
    if ($s === null) { $s = []; try { foreach (rows('SELECT k,v FROM settings') as $r) $s[$r['k']] = $r['v']; } catch (Throwable $e) {} }
    return isset($s[$k]) && $s[$k] !== '' ? $s[$k] : $def;
}
function pset_save($k, $v) { q('INSERT INTO settings (k,v) VALUES (?,?) ON DUPLICATE KEY UPDATE v=VALUES(v)', [$k, $v]); }

/* ---------- Archivos ---------- */
function upload_dirs() {
    foreach (['public', 'private'] as $x) {
        $dir = ROOT . "/uploads/$x"; if (!is_dir($dir)) @mkdir($dir, 0755, true);
        $f = "$dir/.htaccess";
        if (!is_file($f)) @file_put_contents($f, $x === 'private'
            ? "<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n"
            : "<FilesMatch \"\\.(php|phtml|phar|php\\d|cgi|pl)$\">\n<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n</FilesMatch>\n");
    }
}
/* Guarda una imagen (o PDF si es voucher) y devuelve su nombre; null si no se envió nada. */
function upload($field, $where = 'public', $max = 1000) {
    $f = $_FILES[$field] ?? null;
    if (!$f || is_array($f['error']) || $f['error'] === UPLOAD_ERR_NO_FILE) return null;
    if ($f['error'] !== UPLOAD_ERR_OK) fail('No se pudo subir el archivo. Puede ser muy pesado.');
    if ($f['size'] > 10 * 1024 * 1024) fail('El archivo pesa más de 10 MB.');
    upload_dirs();
    $info = @getimagesize($f['tmp_name']);
    $types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
    $dir = ROOT . "/uploads/$where/";
    if (!$info || !isset($types[$info[2]])) {
        if ($where === 'private' && file_get_contents($f['tmp_name'], false, null, 0, 5) === '%PDF-') {
            $n = token() . '.pdf'; if (!move_uploaded_file($f['tmp_name'], $dir . $n)) fail('No se pudo guardar el archivo.'); return $n;
        }
        fail($where === 'private' ? 'Sube una imagen JPG, PNG, WebP o un PDF.' : 'Sube una imagen JPG, PNG o WebP.');
    }
    $ext = $types[$info[2]]; $n = token() . '.' . $ext;
    if ($info[0] * $info[1] > 50000000) fail('La imagen es demasiado grande.');
    $src = null;
    if (function_exists('imagecreatetruecolor')) {
        @ini_set('memory_limit', '384M');
        $fn = ['jpg' => 'imagecreatefromjpeg', 'png' => 'imagecreatefrompng', 'webp' => 'imagecreatefromwebp'][$ext];
        if (function_exists($fn)) $src = @$fn($f['tmp_name']);
    }
    if ($src) {
        if ($ext === 'jpg' && function_exists('exif_read_data')) {
            $ex = @exif_read_data($f['tmp_name']); $rot = [3 => 180, 6 => -90, 8 => 90][$ex['Orientation'] ?? 0] ?? 0;
            if ($rot) $src = imagerotate($src, $rot, 0);
        }
        $w = imagesx($src); $hh = imagesy($src); $k = min(1, $max / max($w, $hh)); $nw = max(1, (int)($w * $k)); $nh = max(1, (int)($hh * $k));
        $im = imagecreatetruecolor($nw, $nh); imagealphablending($im, false); imagesavealpha($im, true);
        imagecopyresampled($im, $src, 0, 0, 0, 0, $nw, $nh, $w, $hh);
        $ok = $ext === 'jpg' ? imagejpeg($im, $dir . $n, 84) : ($ext === 'png' ? imagepng($im, $dir . $n, 7) : imagewebp($im, $dir . $n, 84));
        if ($ok) return $n;
    }
    if (!move_uploaded_file($f['tmp_name'], $dir . $n)) fail('No se pudo guardar la imagen.');
    return $n;
}
/* Varias imágenes de un mismo campo (name="x[]"). Devuelve sus nombres. */
function upload_many($field, $where, $max, $limit) {
    $f = $_FILES[$field] ?? null; $r = []; if (!$f || !is_array($f['error'])) return $r;
    try {
        foreach (array_keys($f['error']) as $i) {
            if ($f['error'][$i] === UPLOAD_ERR_NO_FILE) continue; if (count($r) >= $limit) fail($limit > 0 ? "Puedes agregar $limit imágenes más." : 'Ya tiene el máximo de imágenes.');
            $_FILES['_una'] = ['name' => $f['name'][$i], 'type' => $f['type'][$i], 'tmp_name' => $f['tmp_name'][$i], 'error' => $f['error'][$i], 'size' => $f['size'][$i]];
            $n = upload('_una', $where, $max); if (substr((string)$n, -4) === '.pdf') { drop_file($n, $where); fail('Sube solo imágenes JPG, PNG o WebP.'); } if ($n) $r[] = $n;
        }
    } catch (UserError $e) { foreach ($r as $n) drop_file($n, $where); throw $e; }
    return $r;
}
function img($n) { return $n ? (defined('ABS') ? ABS : '') . 'uploads/public/' . rawurlencode($n) : ''; }
function drop_file($n, $where = 'public') { if ($n) @unlink(ROOT . "/uploads/$where/" . basename($n)); }

/* ---------- Usuarios y permisos ---------- */
const METHODS = ['efectivo' => 'Efectivo', 'tarjeta' => 'Tarjeta', 'transferencia' => 'Transferencia', 'otro' => 'Otro'];
const CYCLES = ['mensual' => ['Mensual', '+1 month'], 'trimestral' => ['Trimestral', '+3 months'], 'semestral' => ['Semestral', '+6 months'], 'anual' => ['Anual', '+1 year']];
/* Funciones que el propietario puede dar a un rol: clave => [nombre, explicación, permisos internos] */
const FUNCS = [
    'pedidos' => ['Mesas y pedidos', 'Abrir mesas, agregar productos y enviar pedidos', ['mesas', 'orden']],
    'cobrar' => ['Cobrar', 'Registrar pagos, descuentos y otros cargos, y anular pedidos sin cobrar', ['cobrar']],
    'libre' => ['Venta libre', 'Vender algo que no está en el catálogo, con precio escrito a mano', ['libre']],
    'cocina' => ['Cocina', 'Pantalla de pedidos por preparar', ['cocina']],
    'ventas' => ['Ventas del día', 'Solo las ventas y tickets de hoy. El historial completo es del propietario', ['ventas']],
    'anular' => ['Anular ventas cobradas', 'Devuelve la existencia y quita la venta', ['anular']],
    'caja' => ['Caja', 'Abrir y cerrar caja', ['caja']],
    'gastos' => ['Gastos', 'Registrar y ver gastos', ['gastos']],
    'clientes' => ['Clientes', '', ['clientes']],
    'productos' => ['Productos', 'Precios, costos, categorías y existencias', ['productos']],
    'proveedores' => ['Proveedores', '', ['proveedores']],
    'compras' => ['Compras', '', ['compras']],
    'reportes' => ['Inicio y reportes', 'Ve ventas, costos y ganancias', ['inicio', 'reportes']],
    'configuracion' => ['Mi negocio', 'Datos, colores, mesas, QR y cuenta bancaria. No incluye usuarios ni roles', ['configuracion']],
];
/* Cobrar, anular y ver ventas se hacen desde la pantalla del pedido */
function clean_funcs($l) { $l = array_values(array_intersect(array_keys(FUNCS), is_array($l) ? $l : [])); if (array_intersect(['cobrar', 'anular', 'ventas', 'libre'], $l) && !in_array('pedidos', $l, true)) array_unshift($l, 'pedidos'); return $l; }
/* Usuario para entrar: un nombre corto o un correo. Se guarda en users.email. */
function login_name($s) {
    $s = mb_strtolower(trim((string)$s)); if (strpos($s, '@') !== false) { if (!filter_var($s, FILTER_VALIDATE_EMAIL) || strlen($s) > 150) fail('El correo no es válido.'); return $s; }
    if (!preg_match('/^[a-z0-9][a-z0-9._-]{2,39}$/', $s)) fail('El usuario debe tener de 3 a 40 caracteres: letras sin tilde ni ñ, números, punto o guion, sin espacios.');
    return $s;
}
function login_free($s, $id = 0) {
    if (!val('SELECT 1 FROM users WHERE email=? AND id<>?', [$s, $id])) return;
    if (strpos($s, '@') !== false) fail('Ya existe un usuario con ese correo.');
    for ($i = 2; val('SELECT 1 FROM users WHERE email=?', [$s . $i]); $i++); fail("El usuario \"$s\" ya está en uso. Puedes usar \"$s$i\".");
}
function is_owner() { $u = user(); return $u && ($u['role'] === 'super' || $u['role'] === 'propietario'); }
function pass_mark($u) { return substr(hash('sha256', $u['password']), 0, 20); }
/* Límite de repeticiones por clave; protege lo que se puede usar sin iniciar sesión */
function throttle($key, $max, $secs, $msg = 'Demasiados intentos seguidos. Espera un momento.') {
    $k = substr(hash('sha256', $key), 0, 40); if (mt_rand(1, 50) === 1) q('DELETE FROM hits WHERE created_at<?', [date('Y-m-d H:i:s', time() - 7200)]);
    if ((int)val('SELECT COUNT(*) FROM hits WHERE k=? AND created_at>?', [$k, date('Y-m-d H:i:s', time() - $secs)]) >= $max) fail($msg);
    ins('hits', ['k' => $k, 'created_at' => date('Y-m-d H:i:s')]);
}
function user() {
    static $u = false;
    if ($u === false) $u = empty($_SESSION['uid']) ? null : row('SELECT * FROM users WHERE id=? AND active=1', [$_SESSION['uid']]);
    if ($u && isset($_SESSION['pv']) && !hash_equals($_SESSION['pv'], pass_mark($u))) $u = null; // cambió la contraseña: se cierran las demás sesiones
    return $u;
}
function is_super() { $u = user(); return $u && $u['role'] === 'super'; }
function can($perm) {
    $u = user(); if (!$u) return false;
    if (is_owner() || $perm === 'perfil') return true;
    static $p = null;
    if ($p === null) { $p = []; foreach (explode(',', (string)val('SELECT perms FROM roles WHERE id=? AND business_id=?', [(int)$u['role_id'], (int)$u['business_id']])) as $f) if (isset(FUNCS[$f])) $p = array_merge($p, FUNCS[$f][2]); }
    return in_array($perm, $p, true);
}
function need($perm) { if (!can($perm)) fail('Tu usuario no tiene permiso para esto.'); }
/* Negocio activo: el del usuario, o el que el administrador abrió con "Entrar". */
function business() {
    static $b = false;
    if ($b === false) { $u = user(); $id = $u ? ($u['role'] === 'super' ? ($_SESSION['as_biz'] ?? 0) : $u['business_id']) : 0; $b = $id ? row('SELECT * FROM businesses WHERE id=?', [$id]) : null; }
    return $b;
}
function membership_ok($b) {
    if (!$b || $b['status'] !== 'activo') return false;
    return !$b['due_date'] || date('Y-m-d') <= date('Y-m-d', strtotime($b['due_date'] . ' +' . (int)pset('grace_days', 3) . ' days'));
}
function days_left($b) { return $b['due_date'] ? (int)round((strtotime($b['due_date']) - strtotime(date('Y-m-d'))) / 86400) : 9999; }

/* Fila de una tabla, solo si es del negocio actual */
function own($t, $id) { global $B; $r = row("SELECT * FROM `$t` WHERE id=? AND business_id=?", [(int)$id, $B['id']]); if (!$r) fail('No se encontró el registro.'); return $r; }

if ($CFG && !defined('INSTALLING')) {
    require_once __DIR__ . '/schema.php'; require_once __DIR__ . '/alerts.php';
    if ((int)pset('schema', 0) < SCHEMA_VERSION) migrate();
    /* Cuando alguien ya entró por https en este dominio, el http se manda siempre a https */
    if (!$https && ($_SERVER['REQUEST_METHOD'] ?? '') === 'GET' && pset('https_host') !== '' && pset('https_host') === ($_SERVER['HTTP_HOST'] ?? '')) { header('Location: https://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'], true, 302); exit; }
}
