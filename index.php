<?php
require __DIR__ . '/app/boot.php';
require __DIR__ . '/app/layout.php';
$post = $_SERVER['REQUEST_METHOD'] === 'POST';
if ($post && !$_POST && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) fail('El archivo es muy pesado para el servidor.');
if ($post) csrf_check();

if (!user()) { require __DIR__ . '/app/pages/login.php'; exit; }
if ($post && p('act') === 'salir') { if (!empty($_SESSION['push'])) q('DELETE FROM push_subs WHERE hash=?', [$_SESSION['push']]); $_SESSION = []; session_destroy(); go('index.php'); }
if (is_super() && isset($_GET['salir_negocio'])) { unset($_SESSION['as_biz']); go(url('admin')); }
$B = business();
if (!is_super() && !$B) fail('Tu usuario no tiene un negocio asignado.');

$P = g('p');
$home = !$B ? 'admin' : (can('inicio') ? 'inicio' : '');
if ($home === '') { $home = 'perfil'; foreach (['mesas', 'cocina', 'ventas', 'caja', 'productos', 'clientes', 'proveedores', 'compras', 'gastos', 'configuracion'] as $x) if (can($x)) { $home = $x; break; } }
if ($P === '') go(url($home));
$admin = ['admin', 'negocios', 'pagos', 'plataforma'];
$biz = ['inicio', 'mesas', 'orden', 'libre', 'eventos', 'cocina', 'ventas', 'caja', 'productos', 'clientes', 'proveedores', 'compras', 'gastos', 'reportes', 'configuracion', 'membresia'];
if (($P === 'manual' || $P === 'ordenar') && !$B) go(url('admin'));
if ($P === 'ordenar' && !is_owner()) go('index.php');
if ($P !== 'perfil' && $P !== 'manual' && $P !== 'ordenar') {
    if (in_array($P, $admin, true)) { if (!is_super()) go('index.php'); $B = null; }
    elseif (in_array($P, $biz, true)) {
        if (!$B) go(url('admin'));
        if (!is_super() && !membership_ok($B) && $P !== 'membresia') {
            if (user()['role'] === 'propietario') go(url('membresia'));
            page_top('Servicio en pausa', ''); echo blank('El sistema está en pausa', 'El propietario debe renovar la membresía para seguir usándolo.'); page_end(); exit;
        }
        if (!can($P)) go(url($home));
    } else go('index.php');
}
/* Un error de validación en un formulario regresa a la misma página con el mensaje. */
try { require __DIR__ . "/app/pages/$P.php"; }
catch (UserError $e) {
    if (!$post) throw $e;
    flash($e->getMessage(), 'bad'); go('index.php?' . http_build_query($_GET));
}
