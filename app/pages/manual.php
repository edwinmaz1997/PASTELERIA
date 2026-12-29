<?php
defined('APP') || exit; require ROOT . '/app/manual.php';
$own = is_owner(); $rol = null; $roles = $own ? rows('SELECT id,name,perms FROM roles WHERE business_id=? ORDER BY id', [$B['id']]) : [];
foreach ($roles as $x) if ((int)$x['id'] === (int)g('rol')) $rol = $x;
if ($rol) { $pp = ['perfil']; foreach (clean_funcs(explode(',', $rol['perms'])) as $f) $pp = array_merge($pp, FUNCS[$f][2]); $has = function ($p) use ($pp) { return in_array($p, $pp, true); }; $full = false; }
else { $has = function ($p) { return can($p); }; $full = $own; }
$S = manual_sections($has, $full); $f = function ($t) { return preg_replace('/\*\*(.+?)\*\*/u', '<b>$1</b>', h($t)); };
$name = $rol ? $rol['name'] : ($own ? 'Propietario' : (val('SELECT name FROM roles WHERE id=? AND business_id=?', [(int)user()['role_id'], $B['id']]) ?: 'Sin rol'));
page_top('Manual', 'manual', btn('Imprimir o guardar en PDF', 'print', 'data-print', ''));
if ($roles) { $it = ['' => 'Propietario']; foreach ($roles as $x) $it[$x['id']] = $x['name']; echo '<p class="mute noprint" style="margin-bottom:6px">Ver el manual de:</p>' . chip_nav($it, $rol ? $rol['id'] : '', function ($k) { return url('manual', $k ? ['rol' => $k] : []); }, 'Manual por rol'); }
echo '<div class="mhead"><span class="mark">' . ($B['logo'] ? '<img src="' . h(img($B['logo'])) . '" alt="">' : h(mb_substr($B['name'], 0, 1))) . '</span><div><h2>Manual para ' . h($name) . '</h2><p>' . ($full ? 'Incluye todas las funciones del sistema.' : 'Solo incluye las funciones de este rol. Si cambian, el manual cambia solo.') . '</p></div></div>';
echo '<label class="srch noprint" style="margin-bottom:14px">' . icon('search') . '<input type="search" id="mq" placeholder="¿Qué necesitas hacer?" aria-label="Buscar en el manual" autocomplete="off"></label><nav class="mtoc noprint" id="mtoc" aria-label="Contenido">';
foreach ($S as $x) echo '<a href="#m-' . $x['id'] . '">' . icon($x['icon']) . '<span>' . h($x['title']) . '</span></a>';
echo '</nav><div id="mb">';
foreach ($S as $x) {
    echo '<section class="msec" id="m-' . $x['id'] . '"><header>' . icon($x['icon']) . '<div><h2>' . h($x['title']) . '</h2>' . ($x['intro'] ? '<p>' . $f($x['intro']) . '</p>' : '') . '</div>' . ($x['url'] && !$rol ? '<a class="btn sm noprint" href="' . h($x['url']) . '">Abrir</a>' : '') . '</header>';
    foreach ($x['topics'] as $t) {
        echo '<details><summary>' . h($t['t']) . icon('down') . '</summary><div class="mcon">' . ($t['d'] ? '<p>' . $f($t['d']) . '</p>' : '');
        if ($t['s']) { $ul = in_array($t['t'], ['Moverte por el menú', 'Instalarlo como aplicación', 'Qué avisa', 'Recordatorios', 'Cómo avanza un evento', 'Entender el plano', 'Durante el turno', 'Pantalla de inicio', 'Menú QR y pagos', 'Controlar existencias', 'Editar o eliminar', 'Consultar ventas'], true); echo '<ol' . ($ul ? ' class="dots"' : '') . '>'; /* sin números cuando no son pasos */ foreach ($t['s'] as $s) echo '<li><span>' . $f($s) . '</span></li>'; echo '</ol>'; }
        if ($t['n']) { echo '<ul class="mnote">'; foreach ($t['n'] as $s) echo '<li>' . $f($s) . '</li>'; echo '</ul>'; }
        echo '</div></details>';
    }
    echo '</section>';
}
echo '</div><div class="blank" id="mno" hidden><h2>No encontramos ese tema</h2><p>Prueba con otra palabra, como "mesa", "cobrar" o "pedido".</p></div>'; page_end(['manual.js']);
