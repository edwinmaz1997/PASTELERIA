<?php
defined('APP') || exit;
$cyc = array_map(function ($c) { return $c[0]; }, CYCLES);
/* Aprueba un pago y corre la fecha de vencimiento un ciclo */
function approve_membership($pid) {
    $x = row("SELECT * FROM membership_payments WHERE id=? AND status='pendiente' FOR UPDATE", [$pid]); if (!$x) fail('Ese pago ya fue revisado.');
    $b = row('SELECT * FROM businesses WHERE id=? FOR UPDATE', [$x['business_id']]); $from = $b['due_date'] && $b['due_date'] > date('Y-m-d', strtotime('-31 days')) ? $b['due_date'] : date('Y-m-d');
    $to = add_cycle($from, $x['cycle']);
    upd('membership_payments', ['status' => 'aprobado', 'period_from' => $from, 'period_to' => $to, 'reviewed_at' => date('Y-m-d H:i:s')], $pid);
    upd('businesses', ['due_date' => $to, 'status' => 'activo'], $b['id']);
    return $to;
}
/* Suma meses sin saltarse febrero (31 ene + 1 mes = 28 feb) */
function add_cycle($d, $c) { $m = ['mensual' => 1, 'trimestral' => 3, 'semestral' => 6, 'anual' => 12][$c]; $f = new DateTime(substr($d, 0, 7) . '-01'); $f->modify("+$m months"); return $f->format('Y-m-') . sprintf('%02d', min((int)substr($d, 8, 2), (int)$f->format('t'))); }
/* Borra los movimientos de prueba de un negocio. Conserva productos, categorías, usuarios, roles, mesas con su QR, ajustes y membresía. */
function reset_business($id, $o) {
    $files = tx(function () use ($id, $o) {
        row('SELECT id FROM businesses WHERE id=? FOR UPDATE', [$id]); $f = array_column(rows('SELECT voucher FROM payments WHERE business_id=? AND voucher IS NOT NULL UNION SELECT file FROM event_images WHERE business_id=?', [$id, $id]), 'voucher');
        /* Existencias: "devolver" deshace lo que movieron las ventas (y las compras, si se borran) desde el último conteo físico */
        if ($o['stock'] === 'cero') q('UPDATE products SET stock=0 WHERE business_id=?', [$id]);
        if ($o['stock'] === 'devolver') {
            $rs = "'venta','devolucion'" . ($o['compras'] ? ",'compra','anulacion'" : '');
            foreach (rows("SELECT m.product_id, SUM(m.qty) q FROM stock_moves m WHERE m.business_id=? AND m.reason IN ($rs) AND m.id>COALESCE((SELECT MAX(a.id) FROM stock_moves a WHERE a.product_id=m.product_id AND a.reason='ajuste'),0) GROUP BY m.product_id", [$id]) as $x) q('UPDATE products SET stock=GREATEST(0,stock-?) WHERE id=? AND business_id=?', [$x['q'], $x['product_id'], $id]);
        }
        foreach (['order_items', 'order_guests', 'order_charges'] as $t) q("DELETE x FROM $t x JOIN orders o ON o.id=x.order_id WHERE o.business_id=?", [$id]);
        foreach (['event_dues', 'event_images', 'event_msgs', 'events', 'payments', 'calls', 'alerts', 'orders', 'cash_sessions', 'stock_moves'] as $t) q("DELETE FROM $t WHERE business_id=?", [$id]);
        if ($o['gastos']) { $f = array_merge($f, array_column(rows('SELECT voucher FROM expenses WHERE business_id=? AND voucher IS NOT NULL', [$id]), 'voucher')); q('DELETE FROM expenses WHERE business_id=?', [$id]); } else q('UPDATE expenses SET cash_session_id=NULL WHERE business_id=?', [$id]);
        if ($o['compras']) { $f = array_merge($f, array_column(rows('SELECT voucher FROM purchases WHERE business_id=? AND voucher IS NOT NULL', [$id]), 'voucher')); q('DELETE x FROM purchase_items x JOIN purchases p ON p.id=x.purchase_id WHERE p.business_id=?', [$id]); q('DELETE FROM purchases WHERE business_id=?', [$id]); }
        if ($o['clientes']) q('DELETE FROM customers WHERE business_id=?', [$id]);
        if ($o['proveedores']) { q('UPDATE purchases SET supplier_id=NULL WHERE business_id=?', [$id]); q('UPDATE products SET supplier_id=NULL WHERE business_id=?', [$id]); q('DELETE FROM suppliers WHERE business_id=?', [$id]); }
        q("INSERT INTO stock_moves (business_id,product_id,qty,stock_after,reason,ref,user_id,created_at) SELECT business_id,id,stock,stock,'inicial','Reinicio de datos',?,NOW() FROM products WHERE business_id=? AND track_stock=1 AND stock<>0", [user()['id'], $id]);
        q('UPDATE businesses SET order_seq=0 WHERE id=?', [$id]); return $f;
    });
    foreach ($files as $x) drop_file($x, 'private');
}
if ($P === 'negocios') {
if ($post) {
    $id = (int)p('id'); $a = p('act');
    if ($a === 'guardar') {
        $d = ['name' => cut(p('name'), 120), 'kind' => cut(p('kind'), 60), 'phone' => cut(p('phone'), 40), 'email' => cut(p('bemail'), 150), 'nit' => cut(p('nit'), 30), 'address' => cut(p('address'), 255), 'price' => num(p('price')), 'cycle' => isset(CYCLES[p('cycle')]) ? p('cycle') : 'mensual', 'due_date' => vdate(p('due_date')), 'notes' => cut(p('notes'), 1000)];
        if ($d['name'] === '') fail('Escribe el nombre del negocio.');
        if ($id) { upd('businesses', $d, $id); flash('Negocio guardado.'); }
        else {
            $em = login_name(p('oemail')); if (strlen(p('opass')) < 8) fail('La contraseña del propietario debe tener al menos 8 caracteres.');
            login_free($em);
            $id = tx(function () use ($d, $em) { $b = ins('businesses', $d + ['created_at' => date('Y-m-d H:i:s')]); foreach (DEFAULT_ROLES as $rn => $rf) ins('roles', ['business_id' => $b, 'name' => $rn, 'perms' => $rf]); ins('users', ['business_id' => $b, 'name' => cut(p('oname') ?: $d['name'], 100), 'email' => $em, 'password' => password_hash(p('opass'), PASSWORD_DEFAULT), 'role' => 'propietario', 'created_at' => date('Y-m-d H:i:s')]); return $b; });
            flash('Negocio creado. El propietario ya puede entrar con ' . $em . '.');
        }
        go(url('negocios', ['id' => $id]));
    }
    if (!row('SELECT id FROM businesses WHERE id=?', [$id])) fail('No se encontró el negocio.');
    if ($a === 'reiniciar') {
        $n = val('SELECT name FROM businesses WHERE id=?', [$id]); if (mb_strtolower(p('confirm')) !== mb_strtolower(trim($n))) fail('El nombre no coincide. No se borró nada.');
        reset_business($id, ['stock' => in_array(p('stock'), ['devolver', 'dejar', 'cero'], true) ? p('stock') : 'cero', 'gastos' => (bool)p('gastos'), 'compras' => (bool)p('compras'), 'clientes' => (bool)p('clientes'), 'proveedores' => (bool)p('proveedores')]);
        flash("Datos de $n reiniciados. La próxima venta será la #1.");
    }
    if ($a === 'entrar') { $_SESSION['as_biz'] = $id; go(url('inicio')); }
    if ($a === 'estado') { q("UPDATE businesses SET status=IF(status='activo','suspendido','activo') WHERE id=?", [$id]); flash('Estado actualizado.'); }
    if ($a === 'pago') {
        $f = upload('voucher', 'private', 1600); $am = num(p('amount'), 0.01);
        $to = tx(function () use ($id, $am, $f) { $b = row('SELECT * FROM businesses WHERE id=?', [$id]); return approve_membership(ins('membership_payments', ['business_id' => $id, 'amount' => $am, 'method' => isset(METHODS[p('method')]) ? p('method') : 'otro', 'reference' => cut(p('reference'), 80), 'voucher' => $f, 'cycle' => isset(CYCLES[p('cycle')]) ? p('cycle') : $b['cycle'], 'notes' => cut(p('notes'), 255), 'user_id' => user()['id'], 'created_at' => date('Y-m-d H:i:s')])); });
        flash('Pago registrado. La membresía queda pagada hasta el ' . d($to) . '.');
    }
    if ($a === 'clave') { if (strlen(p('password')) < 8) fail('La contraseña debe tener al menos 8 caracteres.'); q('UPDATE users SET password=? WHERE id=? AND business_id=?', [password_hash(p('password'), PASSWORD_DEFAULT), (int)p('uid'), $id]); flash('Contraseña cambiada.'); }
    go(url('negocios', ['id' => $id]));
}
$base = field('Nombre del negocio', 'name', '', 'required') . field('Tipo', 'kind', '', 'placeholder="Pastelería, cafetería, restaurante" list="kinds"') . '<datalist id="kinds"><option>Pastelería<option>Cafetería<option>Restaurante<option>Bar<option>Comida rápida</datalist>' . field('Teléfono', 'phone', '', 'type="tel"') . field('Correo del negocio', 'bemail', '', 'type="email"') . field('NIT', 'nit') . field('Dirección', 'address') . '<h3>Membresía</h3>' . field('Valor (' . pset('currency', 'Q') . ')', 'price', '', 'type="number" step="0.01" min="0" required') . select_f('Se cobra', 'cycle', $cyc) . field('Próximo vencimiento', 'due_date', date('Y-m-d', strtotime('+1 month')), 'type="date" required') . field('Notas internas', 'notes');
$id = (int)g('id');
if ($id) {
    $b = row('SELECT * FROM businesses WHERE id=?', [$id]); if (!$b) fail('No se encontró el negocio.');
    page_top($b['name'], 'negocios', '<form method="post">' . csrf_field() . '<input type="hidden" name="act" value="entrar"><input type="hidden" name="id" value="' . $id . '"><button class="btn keep">' . icon('store') . '<span>Entrar</span></button></form>' . btn('Registrar pago', 'cash', 'data-open="pago" data-fill=\'' . js(['id' => $id, 'amount' => $b['price'], 'cycle' => $b['cycle']]) . '\'', 'pri keep'));
    $x = days_left($b); $v = row("SELECT COUNT(*) n, COALESCE(SUM(total),0) t FROM orders WHERE business_id=? AND status='cobrada' AND closed_at>=?", [$id, date('Y-m-01')]);
    echo '<div class="figs"><div class="fig main"><span>Membresía ' . mb_strtolower(CYCLES[$b['cycle']][0]) . '</span><b>' . money($b['price']) . '</b></div><div class="fig"><span>Vence</span><b>' . d($b['due_date']) . '</b><small>' . ($x < 0 ? 'Hace ' . -$x . ' días' : "Faltan $x días") . '</small></div><div class="fig"><span>Ventas del mes</span><b>' . (int)$v['n'] . '</b><small>' . money($v['t']) . '</small></div><div class="fig"><span>Estado</span><b>' . ($b['status'] === 'activo' ? 'Activo' : 'Suspendido') . '</b></div></div>';
    echo '<div class="cols"><section class="panel stack"><h2>Datos</h2><p>' . nl2br(h(implode("\n", array_filter([$b['kind'], $b['phone'], $b['email'], $b['nit'] ? 'NIT ' . $b['nit'] : '', $b['address'], $b['notes']]))) ?: 'Sin datos de contacto.') . '</p><div class="chips"><button class="btn sm" data-open="neg" data-title="Editar negocio" data-fill=\'' . js(['id' => $id, 'bemail' => $b['email']] + $b) . '\'>' . icon('edit') . 'Editar</button><form method="post" data-confirm="' . ($b['status'] === 'activo' ? 'El negocio y su menú QR dejarán de funcionar hasta que lo actives.' : '¿Activar este negocio?') . '">' . csrf_field() . '<input type="hidden" name="act" value="estado"><input type="hidden" name="id" value="' . $id . '"><button class="btn sm ' . ($b['status'] === 'activo' ? 'bad' : '') . '">' . ($b['status'] === 'activo' ? 'Suspender' : 'Activar') . '</button></form><button class="btn sm bad" data-open="reset" data-fill=\'' . js(['id' => $id, 'gastos' => 1, 'compras' => 1, 'stock' => 'cero']) . '\'>' . icon('trash') . 'Reiniciar datos</button></div></section><section class="panel"><h2>Usuarios</h2>';
    foreach (rows('SELECT u.*, r.name rol FROM users u LEFT JOIN roles r ON r.id=u.role_id WHERE u.business_id=? ORDER BY u.id', [$id]) as $u) echo '<div class="lrow"><div class="m"><strong>' . h($u['name']) . '</strong><small>' . h($u['email']) . '</small></div>' . pill($u['role'] === 'propietario' ? 'Propietario' : ($u['rol'] ?: 'Sin rol')) . '<button class="btn sm" data-open="clave" data-fill=\'' . js(['id' => $id, 'uid' => $u['id']]) . '\'>Contraseña</button></div>';
    echo '</section></div><section class="panel"><h2>Pagos de membresía</h2>';
    [$r, $pg] = paged('SELECT * FROM membership_payments WHERE business_id=? ORDER BY id DESC', [$id], 10); if (!$r) echo '<p class="mute">Aún no hay pagos registrados.</p>';
    foreach ($r as $y) echo '<div class="lrow"><div class="m"><strong>' . money($y['amount']) . ', ' . mb_strtolower(METHODS[$y['method']] ?? $y['method']) . '</strong><small>' . dt($y['created_at']) . ($y['period_to'] ? '. Cubre del ' . d($y['period_from']) . ' al ' . d($y['period_to']) : '') . ($y['reference'] ? '. Ref. ' . h($y['reference']) : '') . '</small></div>' . pill(ucfirst($y['status']), ['aprobado' => 'good', 'pendiente' => 'warn', 'rechazado' => 'bad'][$y['status']]) . voucher_link($y['voucher']) . '</div>';
    echo $pg . '</section>' . modal('pago', 'Registrar pago', field('Monto', 'amount', '', 'type="number" step="0.01" min="0.01" required') . select_f('Período que paga', 'cycle', $cyc) . select_f('Forma de pago', 'method', METHODS, 'transferencia') . field('No. de voucher o boleta', 'reference') . file_f('Foto del voucher', 'voucher', VOUCHER_ACCEPT) . field('Notas', 'notes'), 'pago', 'Registrar pago', true)
        . modal('reset', 'Reiniciar datos de prueba', '<div class="notice bad wide" style="margin:0">Se borran para siempre las ventas, pedidos, pagos con sus vouchers, cierres de caja y kardex. No se puede deshacer.</div><p class="wide"><strong>Se conserva:</strong> productos, variantes, categorías, usuarios, roles, mesas con su QR, logo, colores y membresía.</p><h3>Borrar también</h3>' . check_f('Gastos', 'gastos') . check_f('Compras', 'compras') . check_f('Clientes', 'clientes') . check_f('Proveedores', 'proveedores') . '<div class="wide">' . select_f('Existencias y kardex', 'stock', ['cero' => 'Poner todo en cero y kardex vacío', 'devolver' => 'Volver a la existencia inicial, sin las pruebas', 'dejar' => 'Dejar la existencia actual']) . '</div><div class="wide">' . field('Para confirmar, escribe: ' . $b['name'], 'confirm', '', 'required autocomplete="off"') . '</div>', 'reiniciar', 'Borrar y reiniciar')
        . modal('clave', 'Cambiar contraseña', '<input type="hidden" name="uid">' . field('Nueva contraseña', 'password', '', 'minlength="8" required autocomplete="off"', 'Mínimo 8 caracteres'), 'clave') . modal('neg', 'Editar negocio', $base, 'guardar');
    page_end(); return;
}
page_top('Negocios', 'negocios', btn('Nuevo negocio', 'plus', 'data-open="nuevo" id="bn"'));
[$r, $pg] = paged('SELECT * FROM businesses WHERE name LIKE ? ORDER BY name', ['%' . g('s') . '%']);
echo searchbar('Buscar negocio');
if (!$r) echo blank(g('s') ? 'No hay resultados' : 'Crea tu primer negocio', g('s') ? 'Prueba con otro nombre.' : 'Cada negocio tiene su propio menú, mesas, usuarios y colores.', btn('Nuevo negocio', 'plus', 'data-open="nuevo"'));
else { echo '<div class="list">'; foreach ($r as $b) { $x = days_left($b); echo '<a class="lrow" href="' . url('negocios', ['id' => $b['id']]) . '"><span class="thumb">' . ($b['logo'] ? '<img class="thumb" src="' . h(img($b['logo'])) . '" alt="">' : h(mb_substr($b['name'], 0, 1))) . '</span><div class="m"><strong>' . h($b['name']) . '</strong><small>' . h($b['kind'] ?: 'Sin tipo') . ', vence ' . d($b['due_date']) . '</small></div><span class="amt">' . money($b['price']) . '</span>' . ($b['status'] !== 'activo' ? pill('Suspendido', 'bad') : ($x < 0 ? pill('Vencido', 'bad') : ($x <= 7 ? pill('Por vencer', 'warn') : pill('Al día', 'good')))) . '</a>'; } echo '</div>' . $pg; }
echo modal('nuevo', 'Nuevo negocio', $base . '<h3>Cuenta del propietario</h3>' . field('Nombre', 'oname', '', 'required') . field('Usuario o correo para entrar', 'oemail', '', 'autocapitalize="none" autocomplete="off" required', 'Ejemplo: carla.lopez') . field('Contraseña', 'opass', '', 'minlength="8" required autocomplete="off"', 'Mínimo 8 caracteres'), 'guardar', 'Crear negocio');
page_end(); if (isset($_GET['nuevo'])) echo '<script nonce="' . NONCE . '">document.getElementById("bn").click()</script>';
}
