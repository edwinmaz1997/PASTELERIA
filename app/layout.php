<?php
defined('APP') || exit;
const ICONS = [
 'grip' => '<path d="M5 8h14M5 12h14M5 16h14"/>', 'up' => '<path d="M6 14.5l6-6 6 6"/>',
 'home' => '<path d="M4 11l8-7 8 7v8a1 1 0 0 1-1 1h-4v-6H9v6H5a1 1 0 0 1-1-1z"/>', 'mesa' => '<path d="M3 9h18M5 9l1.5 11M19 9l-1.5 11M4 5h16v4H4z"/>', 'cart' => '<path d="M3 4h2.5l2.3 11h10.4L20.5 7H6.3"/><circle cx="9" cy="19.5" r="1.3"/><circle cx="17" cy="19.5" r="1.3"/>',
 'chef' => '<path d="M7 14v6h10v-6M7 14a4 4 0 1 1 1.4-7.7 4 4 0 0 1 7.2 0A4 4 0 1 1 17 14zM7 17h10"/>', 'receipt' => '<path d="M6 3h12v18l-3-2-3 2-3-2-3 2zM9 8h6M9 12h6"/>', 'cash' => '<rect x="3" y="6" width="18" height="12" rx="2"/><circle cx="12" cy="12" r="2.6"/><path d="M6.5 9.5v0M17.5 14.5v0"/>',
 'box' => '<path d="M4 8l8-4 8 4v8l-8 4-8-4zM4 8l8 4 8-4M12 12v8"/>', 'users' => '<circle cx="9" cy="8.5" r="3.2"/><path d="M3 19c.5-3.4 2.8-5 6-5s5.500 1.600 6 5M15.500 5.600a3.200 3.200 0 0 1 0 5.800M17.500 14.400c2 .7 3.200 2.200 3.500 4.600"/>',
 'truck' => '<path d="M3 6h11v10H3zM14 10h4l3 3v3h-7z"/><circle cx="7" cy="17.500" r="1.700"/><circle cx="17" cy="17.500" r="1.700"/>', 'bag' => '<path d="M5 8h14l-1 12H6zM9 8V6.500a3 3 0 0 1 6 0V8"/>', 'out' => '<path d="M12 4v11M7.500 10.500L12 15l4.500-4.500M4 20h16"/>', 'chart' => '<path d="M4 20h16M7 16v-5M12 16V6M17 16v-8"/>',
 'gear' => '<circle cx="12" cy="12" r="3"/><path d="M12 3v3M12 18v3M3 12h3M18 12h3M5.600 5.600l2.100 2.100M16.300 16.300l2.100 2.100M18.400 5.600l-2.100 2.100M7.700 16.300l-2.100 2.100"/>', 'card' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 10h18M7 15h4"/>', 'ban' => '<circle cx="12" cy="12" r="8"/><path d="M6.5 6.5l11 11"/>', 'warn' => '<path d="M12 4L2.800 19.500h18.400zM12 10v4.500M12 17v0"/>', 'ask' => '<circle cx="12" cy="12" r="8.500"/><path d="M9.700 9.500a2.400 2.400 0 1 1 3.300 2.300c-.7.3-1 .8-1 1.700M12 16.300v0"/>', 'img' => '<rect x="3.500" y="5" width="17" height="14" rx="2"/><circle cx="8.500" cy="10" r="1.500"/><path d="M4 17l5-4.500 3.500 3 3-2.500 5 4"/>', 'filter' => '<path d="M4 6h16M7 12h10M10 18h4"/>', 'down' => '<path d="M6 9.5l6 6 6-6"/>', 'cal' => '<rect x="4" y="5.500" width="16" height="14.500" rx="2"/><path d="M4 10h16M8.500 3.500v4M15.500 3.500v4"/>', 'next' => '<path d="M9 5l7 7-7 7"/>', 'more' => '<circle cx="5" cy="12" r="1.300"/><circle cx="12" cy="12" r="1.300"/><circle cx="19" cy="12" r="1.300"/>',
 'plus' => '<path d="M12 5v14M5 12h14"/>', 'minus' => '<path d="M5 12h14"/>', 'x' => '<path d="M6 6l12 12M18 6L6 18"/>', 'edit' => '<path d="M4 20l1-4L16 5l3 3L8 19zM14 7l3 3"/>', 'trash' => '<path d="M5 7h14M10 7V4.500h4V7M7 7l1 13h8l1-13"/>', 'search' => '<circle cx="11" cy="11" r="6"/><path d="M20 20l-4.500-4.500"/>', 'print' => '<path d="M7 9V4h10v5M7 17H4V9h16v8h-3M7 14h10v6H7z"/>',
 'qr' => '<path d="M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h2v2h-2zM18 14h2M14 18v2M18 18h2v2h-2z"/>', 'back' => '<path d="M15 5l-7 7 7 7"/>', 'check' => '<path d="M5 12.500l4.500 4.500L19 7.500"/>', 'bell' => '<path d="M6 16V11a6 6 0 0 1 12 0v5l1.500 2h-15zM10 20.500h4"/>', 'store' => '<path d="M4 10l1.500-6h13L20 10a2.700 2.700 0 0 1-5.300 0 2.700 2.700 0 0 1-5.400 0A2.700 2.700 0 0 1 4 10zM5.500 13v7h13v-7M10 20v-4h4v4"/>',
 'share' => '<circle cx="6" cy="12" r="2.500"/><circle cx="17.500" cy="6" r="2.500"/><circle cx="17.500" cy="18" r="2.500"/><path d="M8.200 10.900l7-3.700M8.200 13.100l7 3.700"/>', 'logout' => '<path d="M14 4H5v16h9M10 12h10M16.500 8.500L20 12l-3.500 3.500"/>', 'clip' => '<path d="M19 11l-7.500 7.500a4.200 4.200 0 0 1-6-6L13.500 4.500a2.800 2.800 0 0 1 4 4L9.700 16.300a1.400 1.400 0 0 1-2-2L14.500 7.500"/>', 'swap' => '<path d="M4 8h14M14.500 4.500L18 8l-3.500 3.500M20 16H6M9.500 12.500L6 16l3.500 3.500"/>', 'note' => '<path d="M5 4h14v11l-5 5H5zM14 20v-5h5M8.500 9h7M8.500 12.500h4"/>',
];
const BELL = '<button type="button" class="ib bellb" aria-label="Avisos"><svg class="ic" aria-hidden="true"><use href="#i-bell"/></svg></button>';
function icon($n, $c = '') { return '<svg class="ic ' . $c . '" aria-hidden="true"><use href="#i-' . $n . '"/></svg>'; }
function sprite() { $s = '<svg width="0" height="0" style="position:absolute" aria-hidden="true">'; foreach (ICONS as $k => $v) $s .= '<symbol id="i-' . $k . '" viewBox="0 0 24 24">' . $v . '</symbol>'; return $s . '</svg>'; }
function asset($f) { return (defined('ABS') ? ABS : '') . "assets/$f?v=" . (@filemtime(ROOT . "/assets/$f") ?: 1); }
function brand_css($c, $c2) { return ":root{--brand:$c;--on-brand:" . on_color($c) . ';--brand-ink:' . ink_color($c) . ";--brand2:$c2;--on-brand2:" . on_color($c2) . '}'; }
function head($title, $c, $c2, $extra = '') {
    header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no,viewport-fit=cover"><title>' . h($title) . '</title><meta name="theme-color" content="' . h($c2) . '"><meta name="robots" content="noindex"><meta name="csrf" content="' . csrf() . '"><link rel="preload" href="' . (defined('ABS') ? ABS : '') . 'assets/fonts/figtree.woff2" as="font" type="font/woff2" crossorigin><link rel="stylesheet" href="' . asset('app.css') . '"><style>' . brand_css($c, $c2) . '</style>' . $extra . '</head>';
}
/* Menú según rol: clave => [texto, icono] */
function nav_items() {
    global $B;
    if (!$B) return ['admin' => ['Resumen', 'chart'], 'negocios' => ['Negocios', 'store'], 'pagos' => ['Pagos', 'card'], 'plataforma' => ['Ajustes', 'gear']];
    $all = ['orden' => ['Vender', 'cart'], 'mesas' => ['Mesas', 'mesa'], 'inicio' => ['Inicio', 'home'], 'cocina' => ['Cocina', 'chef'], 'eventos' => ['Eventos', 'cal'], 'ventas' => ['Ventas', 'receipt'], 'caja' => ['Caja', 'cash'], 'productos' => ['Productos', 'box'], 'clientes' => ['Clientes', 'users'], 'proveedores' => ['Proveedores', 'truck'], 'compras' => ['Compras', 'bag'], 'gastos' => ['Gastos', 'out'], 'reportes' => ['Reportes', 'chart'], 'configuracion' => ['Mi negocio', 'gear'], 'membresia' => ['Membresía', 'card']];
    $all = array_filter($all, function ($k) { return can($k); }, ARRAY_FILTER_USE_KEY); $o = [];
    foreach (nav_saved() as $k) if (isset($all[$k])) $o[$k] = $all[$k];
    return $o + $all; // lo que se agregue después al sistema queda al final
}
/* Orden que el propietario eligió para su menú; las primeras 4 van abajo en el celular */
function nav_saved() { $n = is_owner() ? (string)(user()['nav'] ?? '') : ''; return $n === '' ? [] : explode(',', $n); }
function nav_bottom($keys) { return count($keys) <= 5 ? $keys : (nav_saved() ? array_slice($keys, 0, 4) : array_slice(array_values(array_intersect(['orden', 'mesas', 'cocina', 'ventas'], $keys)), 0, 4)); }
function page_top($title, $cur, $actions = '', $class = '') {
    global $B; $u = user(); $c = $B['color'] ?? pset('color', '#b3123f'); $c2 = $B['color2'] ?? pset('color2', '#1f3d4d');
    $name = $B['name'] ?? pset('name', 'Mesa Lista'); $logo = $B ? $B['logo'] : pset('logo');
    head("$title | $name", $c, $c2, $B ? '<link rel="manifest" href="manifest.php" crossorigin="use-credentials">' : '');
    $nav = nav_items(); $keys = array_keys($nav); $bottom = array_slice($keys, 0, count($keys) > 5 ? 4 : 5);
    if ($B) $bottom = nav_bottom($keys);
    $link = function ($k, $cls = '') use ($nav, $cur) { return '<a class="' . $cls . ($k === $cur ? ' on' : '') . '" href="' . url($k) . '"' . ($k === $cur ? ' aria-current="page"' : '') . '>' . icon($nav[$k][1]) . '<span>' . $nav[$k][0] . '</span></a>'; };
    $mark = $logo ? '<img src="' . h(img($logo)) . '" alt="">' : '<b>' . h(mb_strtoupper(mb_substr($name, 0, 1))) . '</b>';
    echo '<body class="shell ' . $class . '">' . sprite();
    echo '<aside class="side"><div class="who"><span class="mark">' . $mark . '</span><div><strong>' . h($name) . '</strong><small>' . h($u['name']) . '</small></div></div><nav aria-label="Principal">';
    foreach ($keys as $k) echo $link($k);
    echo '</nav><div class="side-end">';
    $exit = '<form method="post" action="index.php"><input type="hidden" name="act" value="salir">' . csrf_field() . '<button class="navbtn">' . icon('logout') . '<span>Cerrar sesión</span></button></form>';
    if (is_super() && $B) echo '<a href="' . url('admin', ['salir_negocio' => 1]) . '">' . icon('back') . '<span>Volver al admin</span></a>';
    if ($B) echo '<a class="' . ($cur === 'manual' ? 'on' : '') . '" href="' . url('manual') . '">' . icon('ask') . '<span>Manual</span></a>';
    echo '<a href="' . url('perfil') . '">' . icon('users') . '<span>Mi cuenta</span></a>' . $exit . '</div></aside>';
    echo '<main id="main">';
    if (is_super() && $B) echo '<div class="notice info slim">Estás dentro de ' . h($B['name']) . ' como administrador. <a href="' . url('admin', ['salir_negocio' => 1]) . '">Volver al admin</a></div>';
    if ($B && $u['role'] === 'propietario' && $cur !== 'membresia') { $dl = days_left($B); if ($dl <= 5) echo '<div class="notice warn slim">' . ($dl < 0 ? 'Tu membresía venció el ' . d($B['due_date']) . '.' : ($dl === 0 ? 'Tu membresía vence hoy.' : "Tu membresía vence en $dl " . ($dl === 1 ? 'día' : 'días') . '.')) . ' <a href="' . url('membresia') . '">Pagar</a></div>'; }
    echo '<header class="top"><h1>' . h($title) . '</h1><div class="acts">' . $actions . ($B ? BELL : '') . '</div></header>';
    foreach ($_SESSION['flash'] ?? [] as $f) echo '<div class="notice ' . ($f[0] === 'ok' ? 'good' : 'bad') . '" role="status">' . h($f[1]) . '</div>';
    unset($_SESSION['flash']);
    $GLOBALS['_nav'] = [$keys, $bottom, $link, $exit];
}
function page_end($js = []) {
    global $B; [$keys, $bottom, $link, $exit] = $GLOBALS['_nav'];
    echo '</main><nav class="tabs" aria-label="Principal">'; foreach ($bottom as $k) echo $link($k);
    if (count($keys) > count($bottom) || !$B) echo '<button type="button" data-open="mas">' . icon('more') . '<span>Más</span></button>';
    else echo '<a href="' . url('perfil') . '">' . icon('users') . '<span>Cuenta</span></a>';
    echo '</nav><dialog id="mas" class="sheet"><div class="sheet-h"><h2>Menú</h2><button type="button" class="ib" data-close aria-label="Cerrar">' . icon('x') . '</button></div><div class="grid-nav">'; foreach ($keys as $k) echo $link($k);
    if (is_super() && $B) echo '<a href="' . url('admin', ['salir_negocio' => 1]) . '">' . icon('back') . '<span>Admin</span></a>';
    if ($B) echo '<a href="' . url('manual') . '">' . icon('ask') . '<span>Manual</span></a>';
    if ($B && is_owner()) echo '<a href="' . url('ordenar') . '">' . icon('swap') . '<span>Ordenar menú</span></a>';
    echo '<a href="' . url('perfil') . '">' . icon('users') . '<span>Mi cuenta</span></a>' . $exit . '</div></dialog>';
    echo '<script nonce="' . NONCE . '">window.CUR=' . js($B['currency'] ?? pset('currency', 'Q')) . '</script><script src="' . asset('app.js') . '"></script>';
    foreach ($js as $j) echo '<script src="' . asset($j) . '"></script>';
    if ($B) { $vk = is_super() ? null : vapid(); echo '<script nonce="' . NONCE . '">window.PUSH=' . js(is_super() ? 'super' : ($vk['pub'] ?? '')) . '</script><script src="' . asset('alerts.js') . '"></script>'; }
    echo '</body></html>';
}

/* ---------- Piezas de interfaz ---------- */
function btn($label, $ic, $attr = '', $cls = 'pri') { return '<button type="button" class="btn ' . $cls . '" ' . $attr . '>' . icon($ic) . '<span>' . h($label) . '</span></button>'; }
function field($label, $name, $value = '', $attr = '', $hint = '') {
    $type = strpos($attr, 'type=') === false ? 'type="text" ' : '';
    return '<label class="f"><span>' . h($label) . '</span><input name="' . $name . '" value="' . h($value) . '" ' . $type . $attr . '>' . ($hint ? '<small>' . h($hint) . '</small>' : '') . '</label>';
}
function area_f($label, $name, $value = '', $attr = '') { return '<label class="f wide"><span>' . h($label) . '</span><textarea name="' . $name . '" rows="3" ' . $attr . '>' . h($value) . '</textarea></label>'; }
function select_f($label, $name, $opts, $value = '', $attr = '') {
    $o = ''; foreach ($opts as $k => $v) $o .= '<option value="' . h($k) . '"' . ((string)$k === (string)$value ? ' selected' : '') . '>' . h($v) . '</option>';
    return '<label class="f"><span>' . h($label) . '</span><select name="' . $name . '" ' . $attr . '>' . $o . '</select></label>';
}
function check_f($label, $name, $on = false, $hint = '') { return '<label class="sw"><input type="checkbox" name="' . $name . '" value="1"' . ($on ? ' checked' : '') . '><i></i><span>' . h($label) . ($hint ? '<small>' . h($hint) . '</small>' : '') . '</span></label>'; }
/* Archivo con vista previa. $cur: dirección de la imagen que ya está guardada. */
function file_f($label, $name, $accept = 'image/jpeg,image/png,image/webp', $hint = '', $cur = '') {
    $pdf = strpos($accept, 'pdf') !== false;
    return '<label class="f fbox"><span>' . h($label) . '</span><span class="fin"><span class="fpv" data-cur="' . h($cur) . '">' . ($cur ? '<img src="' . h($cur) . '" alt="Imagen actual">' : icon($pdf ? 'clip' : 'img')) . '</span><span class="ftx"><b>' . ($cur ? 'Cambiar imagen' : ($pdf ? 'Elegir foto o PDF' : 'Elegir imagen')) . '</b><small>' . h($cur ? 'Esta es la actual' : ($hint ?: 'Ninguna elegida')) . '</small></span></span><input type="file" name="' . $name . '" accept="' . $accept . '" data-none="' . h($hint ?: 'Ninguna elegida') . '"></label>';
}
const VOUCHER_ACCEPT = 'image/jpeg,image/png,image/webp,application/pdf';
/* Ventana con formulario; data-fill en el botón que la abre llena los campos. */
function modal($id, $title, $body, $act, $save = 'Guardar', $files = false) {
    return '<dialog id="' . $id . '" class="sheet"><form method="post"' . ($files ? ' enctype="multipart/form-data"' : '') . '><div class="sheet-h"><h2 data-title="' . h($title) . '">' . h($title) . '</h2><button type="button" class="ib" data-close aria-label="Cerrar">' . icon('x') . '</button></div><div class="sheet-b form">' . csrf_field() . '<input type="hidden" name="act" value="' . $act . '"><input type="hidden" name="id" value="">' . $body . '</div><div class="sheet-f"><button class="btn pri">' . h($save) . '</button></div></form></dialog>';
}
function act_btn($act, $id, $label, $ic, $confirm = '', $cls = '', $extra = '') {
    return '<form method="post" class="inline"' . ($confirm ? ' data-confirm="' . h($confirm) . '"' : '') . '>' . csrf_field() . '<input type="hidden" name="act" value="' . $act . '"><input type="hidden" name="id" value="' . (int)$id . '">' . $extra . '<button class="ib ' . $cls . '" title="' . h($label) . '" aria-label="' . h($label) . '">' . icon($ic) . '</button></form>';
}
function pill($t, $c = '') { return '<span class="pill ' . $c . '">' . h($t) . '</span>'; }
function blank($title, $text, $btn = '') { return '<div class="blank"><h2>' . h($title) . '</h2><p>' . h($text) . '</p>' . $btn . '</div>'; }
function searchbar($ph, $extra = '') { $hid = ''; foreach (['c', 'f', 'st', 'de', 'a', 'r', 'pv'] as $k) if (g($k) !== '') $hid .= '<input type="hidden" name="' . $k . '" value="' . h(g($k)) . '">'; return '<form class="bar" method="get"><input type="hidden" name="p" value="' . h(g('p')) . '">' . $hid . '<label class="srch">' . icon('search') . '<input type="search" name="s" value="' . h(g('s')) . '" placeholder="' . h($ph) . '" aria-label="' . h($ph) . '"></label>' . $extra . '</form>'; }
/* Opciones en una fila: las que no caben pasan solas a "Ver más". $items: clave => texto o [texto, icono]. Poner primero las importantes. */
function chip_nav($items, $cur, $url, $title, $style = 'margin-bottom:14px') {
    $o = '<div class="chips fit noprint" data-title="' . h($title) . '" style="' . $style . '">';
    foreach ($items as $k => $v) { $on = (string)$k === (string)$cur; $o .= '<a class="chip' . ($on ? ' on' : '') . '"' . ($on ? ' aria-current="true"' : '') . ' href="' . h($url($k)) . '">' . (is_array($v) ? icon($v[1]) . h($v[0]) : h($v)) . '</a>'; }
    return $o . '</div>';
}
/* Botón que muestra el filtro activo y abre sus opciones */
function filter_btn($name, $opts, $title, $ic = 'filter') {
    static $n = 0; $n++; $cur = isset($opts[g($name)]) ? g($name) : ''; $o = '';
    foreach ($opts as $k => $v) $o .= '<a class="o' . ((string)$k === (string)$cur ? ' on' : '') . '" href="' . h('index.php?' . http_build_query([$name => $k] + array_diff_key($_GET, ['pg' => 1]))) . '">' . h($v) . ((string)$k === (string)$cur ? '<span class="r">' . icon('check') . '</span>' : '') . '</a>';
    return '<button type="button" class="btn fil' . ($cur !== '' ? ' on' : '') . '" data-open="fil' . $n . '" aria-label="' . h($title) . '">' . icon($ic) . '<span>' . h($cur !== '' ? $opts[$cur] : ($ic === 'filter' ? 'Filtrar' : $title)) . '</span></button><dialog id="fil' . $n . '" class="sheet small"><div class="sheet-h"><h2>' . h($title) . '</h2><button type="button" class="ib" data-close aria-label="Cerrar">' . icon('x') . '</button></div><div class="sheet-b"><div class="opt">' . $o . '</div></div></dialog>';
}
function daterange($from, $to) {
    $t = date('Y-m-d'); $y = date('Y-m-d', strtotime('-1 day')); $lm = strtotime('first day of last month');
    $R = ['Hoy' => [$t, $t], '7 días' => [date('Y-m-d', strtotime('-6 days')), $t], 'Este mes' => [date('Y-m-01'), $t], 'Ayer' => [$y, $y], '30 días' => [date('Y-m-d', strtotime('-29 days')), $t], 'Mes pasado' => [date('Y-m-01', $lm), date('Y-m-t', $lm)], 'Este año' => [date('Y-01-01'), $t], 'Año pasado' => [date('Y') - 1 . '-01-01', date('Y') - 1 . '-12-31']];
    $keep = array_intersect_key($_GET, array_flip(['p', 'r', 's', 'st', 'pv'])); $u = function ($x) use ($keep) { return h('index.php?' . http_build_query(['de' => $x[0], 'a' => $x[1]] + $keep)); };
    $act = ''; foreach ($R as $n => $x) if ($act === '' && $x === [$from, $to]) $act = $n; $main = ['Hoy', '7 días', 'Este mes']; $other = !in_array($act, $main, true);
    $o = '<div class="dates noprint">'; foreach ($main as $n) $o .= '<a class="' . ($n === $act ? 'on' : '') . '" href="' . $u($R[$n]) . '">' . $n . '</a>';
    $lab = $act ?: ($from === $to ? date('d/m/y', strtotime($from)) : date('d/m', strtotime($from)) . ' al ' . date('d/m', strtotime($to)));
    $o .= '<button type="button" class="' . ($other ? 'on' : '') . '" data-open="fechas">' . icon('cal') . '<span>' . ($other ? $lab : 'Otras fechas') . '</span></button></div><dialog id="fechas" class="sheet small"><div class="sheet-h"><h2>Elegir fechas</h2><button type="button" class="ib" data-close aria-label="Cerrar">' . icon('x') . '</button></div><div class="sheet-b"><div class="tgrid">';
    foreach ($R as $n => $x) $o .= '<a class="' . ($n === $act ? 'on' : '') . '" href="' . $u($x) . '">' . $n . '</a>';
    $o .= '</div><form method="get" class="form keep2" style="margin-top:18px">'; foreach ($keep as $k => $v) if (is_string($v)) $o .= '<input type="hidden" name="' . h($k) . '" value="' . h($v) . '">';
    return $o . '<label class="f"><span>Desde</span><input type="date" name="de" value="' . $from . '" max="' . $t . '" required></label><label class="f"><span>Hasta</span><input type="date" name="a" value="' . $to . '" required></label><button class="btn pri wide">Ver estas fechas</button></form></div></dialog>';
}
function get_range($def = 'month') { $t = date('Y-m-d'); $f = vdate(g('de'), $def === 'month' ? date('Y-m-01') : $t); $a = vdate(g('a'), $t); return $f > $a ? [$a, $f] : [$f, $a]; }
/* Consulta paginada: devuelve [filas, html de paginación] */
function paged($sql, $a, $per = 20) {
    $n = max(1, (int)g('pg', 1)); $sql = preg_replace('/^\s*SELECT /i', 'SELECT SQL_CALC_FOUND_ROWS ', $sql, 1);
    $r = rows($sql . " LIMIT $per OFFSET " . (($n - 1) * $per), $a); $tot = (int)val('SELECT FOUND_ROWS()'); $last = max(1, (int)ceil($tot / $per));
    if ($n > $last) { $n = $last; $r = rows($sql . " LIMIT $per OFFSET " . (($n - 1) * $per), $a); }
    if ($last === 1) return [$r, ''];
    $u = function ($k) { return h('index.php?' . http_build_query(['pg' => $k] + $_GET)); }; $o = ''; $prev = 0;
    foreach (range(1, $last) as $k) if ($k === 1 || $k === $last || abs($k - $n) <= 1) { if ($prev && $k - $prev > 1) $o .= '<span class="gap">…</span>'; $o .= $k === $n ? '<b aria-current="page">' . $k . '</b>' : '<a href="' . $u($k) . '">' . $k . '</a>'; $prev = $k; }
    return [$r, '<nav class="pager noprint" aria-label="Páginas"><small>' . (($n - 1) * $per + 1) . ' a ' . min($tot, $n * $per) . ' de ' . $tot . '</small><div>' . ($n > 1 ? '<a href="' . $u($n - 1) . '" aria-label="Anterior">' . icon('back') . '</a>' : '') . $o . ($n < $last ? '<a href="' . $u($n + 1) . '" aria-label="Siguiente">' . icon('next') . '</a>' : '') . '</div></nav>'];
}
function voucher_link($f, $t = 'Ver voucher') { return $f ? '<a class="ib" target="_blank" href="voucher.php?f=' . h($f) . '" title="' . h($t) . '" aria-label="' . h($t) . '">' . icon('clip') . '</a>' : ''; }
function edit_btn($modal, $data, $title) { return '<button type="button" class="ib" data-open="' . $modal . '" data-title="' . h($title) . '" data-fill=\'' . js($data) . '\' title="Editar" aria-label="Editar">' . icon('edit') . '</button>'; }
