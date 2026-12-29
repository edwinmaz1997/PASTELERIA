<?php
defined('APP') || exit;
function contacts_page($t, $page, $T) {
    global $B, $post;
    if ($post) {
        $id = (int)p('id');
        if (p('act') === 'guardar') { $d = ['name' => cut(p('name'), 120), 'nit' => cut(p('nit'), 30), 'phone' => cut(p('phone'), 40), 'email' => cut(p('email'), 150), 'address' => cut(p('address'), 255), 'notes' => cut(p('notes'), 255)]; if ($d['name'] === '') fail('Escribe el nombre.'); if ($id) { own($t, $id); upd($t, $d, $id, $B['id']); } else ins($t, $d + ['business_id' => $B['id'], 'created_at' => date('Y-m-d H:i:s')]); flash($T['uno'] . ' guardado.'); }
        if (p('act') === 'borrar') { own($t, $id); upd($t, ['active' => 0], $id, $B['id']); flash($T['uno'] . ' eliminado.'); }
        if (p('act') === 'asociar' && $t === 'suppliers') {
            own($t, $id); $ids = array_slice(array_values(array_unique(array_map('intval', json_decode(p('items', '[]'), true) ?: []))), 0, 5000);
            tx(function () use ($id, $ids, $B) {
                q('UPDATE products SET supplier_id=NULL WHERE supplier_id=? AND business_id=?', [$id, $B['id']]);
                foreach (array_chunk($ids, 200) as $c) q('UPDATE products SET supplier_id=? WHERE business_id=? AND type=\'estandar\' AND id IN (' . implode(',', array_fill(0, count($c), '?')) . ')', array_merge([$id, $B['id']], $c));
            }); flash('Productos del proveedor actualizados.'); unset($_GET['asociar']);
        }
        go('index.php?' . http_build_query($_GET));
    }
    page_top($T['titulo'], $page, btn($T['nuevo'], 'plus', 'data-open="c"')); $s = '%' . g('s') . '%'; echo searchbar('Buscar por nombre, NIT o teléfono');
    [$r, $pg] = paged($T['sql'] . ' WHERE x.business_id=? AND x.active=1 AND (x.name LIKE ? OR x.nit LIKE ? OR x.phone LIKE ?) ORDER BY x.name', [$B['id'], $s, $s, $s]);
    if (!$r) echo blank(g('s') === '' ? $T['vacio'] : 'No hay resultados', $T['ayuda'], btn($T['nuevo'], 'plus', 'data-open="c"'));
    else { echo '<div class="list">'; foreach ($r as $x) echo '<div class="lrow"><span class="thumb">' . h(mb_strtoupper(mb_substr($x['name'], 0, 1))) . '</span><div class="m"><strong>' . h($x['name']) . '</strong><small>' . h(implode(', ', array_filter([$x['phone'], $x['nit'] ? 'NIT ' . $x['nit'] : '']))) . '</small></div><div class="right"><span class="amt">' . money($x['t']) . '</span><small style="display:block">' . $T['cuenta']((int)$x['n']) . '</small></div><div class="do">' . ($t === 'suppliers' ? '<button type="button" class="ib" data-asoc="' . $x['id'] . '" data-n="' . h($x['name']) . '" title="Sus productos" aria-label="Productos de ' . h($x['name']) . '">' . icon('box') . '</button>' : '') . edit_btn('c', $x, 'Editar') . act_btn('borrar', $x['id'], 'Eliminar', 'trash', '¿Eliminar a ' . $x['name'] . '?', 'bad') . '</div></div>'; echo '</div>' . $pg; }
    echo modal('c', $T['nuevo'], field('Nombre', 'name', '', 'required') . field('NIT', 'nit', '', 'placeholder="CF"') . field('Teléfono', 'phone', '', 'type="tel"') . field('Correo', 'email', '', 'type="email"') . field('Dirección', 'address') . field('Notas', 'notes'), 'guardar');
    if ($t === 'suppliers') echo '<dialog id="asoc" class="sheet"><form method="post"><div class="sheet-h"><h2></h2><button type="button" class="ib" data-close aria-label="Cerrar">' . icon('x') . '</button></div><div class="sheet-b">' . csrf_field() . '<input type="hidden" name="act" value="asociar"><input type="hidden" name="id"><input type="hidden" name="items"><label class="srch">' . icon('search') . '<input type="search" placeholder="Buscar producto" aria-label="Buscar producto" autocomplete="off"></label><div class="seg" style="margin:10px 0"><button type="button" data-v="mios"></button><button type="button" data-v="libres"></button><button type="button" data-v="todos">Todos</button></div><div class="plist" style="max-height:none"></div></div><div class="sheet-f"><button class="btn pri">Guardar</button></div></form></dialog>';
    page_end();
    if ($t === 'suppliers') { $w = (int)g('asociar') ? row('SELECT id,name FROM suppliers WHERE id=? AND business_id=? AND active=1', [(int)g('asociar'), $B['id']]) : null; echo '<script nonce="' . NONCE . '">const PR=' . js(rows("SELECT p.id,p.name,p.sku,p.supplier_id sup,s.name prov FROM products p LEFT JOIN suppliers s ON s.id=p.supplier_id AND s.active=1 WHERE p.business_id=? AND p.active=1 AND p.type='estandar' ORDER BY p.name", [$B['id']])) . ',OPEN=' . js($w) . '</script><script src="' . asset('asociar.js') . '"></script>'; }
}
