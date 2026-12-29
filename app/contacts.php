<?php
defined('APP') || exit;
function contacts_page($t, $page, $T) {
    global $B, $post;
    if ($post) {
        $id = (int)p('id');
        if (p('act') === 'guardar') { $d = ['name' => cut(p('name'), 120), 'nit' => cut(p('nit'), 30), 'phone' => cut(p('phone'), 40), 'email' => cut(p('email'), 150), 'address' => cut(p('address'), 255), 'notes' => cut(p('notes'), 255)]; if ($d['name'] === '') fail('Escribe el nombre.'); if ($id) { own($t, $id); upd($t, $d, $id, $B['id']); } else ins($t, $d + ['business_id' => $B['id'], 'created_at' => date('Y-m-d H:i:s')]); flash($T['uno'] . ' guardado.'); }
        if (p('act') === 'borrar') { own($t, $id); upd($t, ['active' => 0], $id, $B['id']); flash($T['uno'] . ' eliminado.'); }
        go('index.php?' . http_build_query($_GET));
    }
    page_top($T['titulo'], $page, btn($T['nuevo'], 'plus', 'data-open="c"')); $s = '%' . g('s') . '%'; echo searchbar('Buscar por nombre, NIT o teléfono');
    [$r, $pg] = paged($T['sql'] . ' WHERE x.business_id=? AND x.active=1 AND (x.name LIKE ? OR x.nit LIKE ? OR x.phone LIKE ?) ORDER BY x.name', [$B['id'], $s, $s, $s]);
    if (!$r) echo blank(g('s') === '' ? $T['vacio'] : 'No hay resultados', $T['ayuda'], btn($T['nuevo'], 'plus', 'data-open="c"'));
    else { echo '<div class="list">'; foreach ($r as $x) echo '<div class="lrow"><span class="thumb">' . h(mb_strtoupper(mb_substr($x['name'], 0, 1))) . '</span><div class="m"><strong>' . h($x['name']) . '</strong><small>' . h(implode(', ', array_filter([$x['phone'], $x['nit'] ? 'NIT ' . $x['nit'] : '']))) . '</small></div><div class="right"><span class="amt">' . money($x['t']) . '</span><small style="display:block">' . $T['cuenta']((int)$x['n']) . '</small></div><div class="do">' . ($t === 'suppliers' && can('productos') ? '<a class="ib" href="' . url('productos', ['pv' => $x['id']]) . '" title="Sus productos" aria-label="Productos de ' . h($x['name']) . '">' . icon('box') . '</a>' : '') . edit_btn('c', $x, 'Editar') . act_btn('borrar', $x['id'], 'Eliminar', 'trash', '¿Eliminar a ' . $x['name'] . '?', 'bad') . '</div></div>'; echo '</div>' . $pg; }
    echo modal('c', $T['nuevo'], field('Nombre', 'name', '', 'required') . field('NIT', 'nit', '', 'placeholder="CF"') . field('Teléfono', 'phone', '', 'type="tel"') . field('Correo', 'email', '', 'type="email"') . field('Dirección', 'address') . field('Notas', 'notes'), 'guardar'); page_end();
}
