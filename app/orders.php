<?php
defined('APP') || exit;
/* Lógica de pedidos: mesas, personas, inventario, cobros. La usan el panel y el menú QR. */

/* Reparte $total centavos según pesos, sin perder ni un centavo. */
function allocate($total, $w) {
    $sum = array_sum($w); $o = []; $rem = [];
    if ($sum <= 0) return array_map(function () { return 0; }, $w);
    foreach ($w as $k => $x) { $e = $total * $x / $sum; $o[$k] = (int)floor($e + 1e-9); $rem[$k] = $e - $o[$k]; }
    $left = $total - array_sum($o); arsort($rem);
    foreach ($rem as $k => $_) { if ($left-- <= 0) break; $o[$k]++; }
    return $o;
}
function order_lock($id) { global $B; $o = row('SELECT * FROM orders WHERE id=? AND business_id=? FOR UPDATE', [(int)$id, $B['id']]); if (!$o || ($o['type'] === 'evento' && !is_owner())) fail('No se encontró el pedido.'); return $o; }
/* Quien no es propietario solo ve cuentas abiertas y las cerradas hoy */
function order_guard($id) {
    global $B; if (is_owner()) return;
    if (val("SELECT 1 FROM orders WHERE id=? AND type='evento'", [(int)$id])) fail('No se encontró el pedido.'); // los eventos son solo del propietario
    if (val("SELECT 1 FROM orders WHERE id=? AND business_id=? AND status<>'abierta' AND COALESCE(closed_at,opened_at)<?", [(int)$id, $B['id'], date('Y-m-d 00:00:00')])) fail('Solo puedes ver las ventas de hoy.');
}
function order_open($id) { $o = order_lock($id); if ($o['status'] !== 'abierta') fail('Este pedido ya está cerrado.'); return $o; }

function order_create($type, $mesa_id = null, $label = '') {
    global $B; $u = user();
    q('UPDATE businesses SET order_seq=LAST_INSERT_ID(order_seq+1) WHERE id=?', [$B['id']]);
    $n = (int)val('SELECT LAST_INSERT_ID()');
    return ins('orders', ['business_id' => $B['id'], 'number' => $n, 'type' => $type, 'mesa_id' => $mesa_id, 'label' => cut($label, 80), 'user_id' => $u['id'] ?? null, 'opened_at' => date('Y-m-d H:i:s')]);
}
/* Pedido abierto de la mesa; lo crea si no hay. Bloquea la mesa para que dos personas no abran dos cuentas. */
function mesa_order($mesa_id, $create = true) {
    global $B;
    $m = row('SELECT * FROM mesas WHERE id=? AND business_id=? AND active=1 FOR UPDATE', [(int)$mesa_id, $B['id']]); if (!$m) fail('La mesa no existe.');
    $id = (int)val("SELECT id FROM orders WHERE mesa_id=? AND status='abierta' ORDER BY id LIMIT 1", [$m['id']]);
    return $id ?: ($create ? order_create('mesa', $m['id']) : 0);
}

function stock_move($product_id, $delta, $reason, $ref = '', $strict = true) {
    global $B;
    $p = row('SELECT * FROM products WHERE id=? AND business_id=? FOR UPDATE', [$product_id, $B['id']]);
    if (!$p || !$p['track_stock'] || $p['type'] !== 'estandar') return false;
    $new = round($p['stock'] + $delta, 2);
    if ($strict && $delta < 0 && $new < 0) fail('No hay suficiente existencia de ' . $p['name'] . '. Quedan ' . qty($p['stock']) . '.');
    q('UPDATE products SET stock=? WHERE id=?', [$new, $p['id']]);
    ins('stock_moves', ['business_id' => $B['id'], 'product_id' => $p['id'], 'qty' => $delta, 'stock_after' => $new, 'reason' => $reason, 'ref' => cut($ref, 80), 'user_id' => user()['id'] ?? null, 'created_at' => date('Y-m-d H:i:s')]);
    return true;
}

/* Variantes activas de cada producto: [product_id => [filas]] */
function variants_by_product() {
    global $B; $r = [];
    foreach (rows('SELECT id,product_id,name,price,units FROM product_variants WHERE business_id=? AND active=1 ORDER BY sort,id', [$B['id']]) as $v) $r[$v['product_id']][] = ['id' => (int)$v['id'], 'name' => $v['name'], 'price' => (float)$v['price'], 'units' => (float)$v['units']];
    return $r;
}
function add_items($o, $lines, $source, $auto) {
    global $B; if (!is_array($lines) || !$lines) fail('No hay productos para agregar.');
    if (count($lines) > 80) fail('Son demasiados productos en un solo envío.');
    $now = date('Y-m-d H:i:s'); $gs = array_column(rows('SELECT id FROM order_guests WHERE order_id=?', [$o['id']]), 'id'); $need = [];
    $ev = $o['type'] === 'evento' && val('SELECT status FROM events WHERE order_id=? AND status IN (\'pendiente\',\'programado\')', [$o['id']]); // se prepara y descuenta después
    foreach ($lines as $l) {
        if ($source === 'staff' && !empty($l['libre'])) { /* venta libre: texto, cantidad y precio escritos a mano; no toca el catálogo ni la existencia */
            need('libre'); $n = cut($l['name'] ?? '', 120); if ($n === '') fail('Escribe qué se vende en cada línea.'); $g = (int)($l['guest_id'] ?? 0); if ($g && !in_array($g, $gs)) $g = 0;
            ins('order_items', ['order_id' => $o['id'], 'product_id' => 0, 'guest_id' => $g ?: null, 'name' => $n, 'qty' => round(num($l['qty'] ?? 0, 0.01, 9999), 2), 'price' => dec(cents(num($l['price'] ?? 0, 0, 9999999))), 'cost' => num(($l['cost'] ?? '') === '' ? 0 : $l['cost'], 0, 9999999), 'notes' => cut($l['notes'] ?? '', 160), 'togo' => !empty($l['togo']) ? 1 : 0, 'status' => $ev ? 'programado' : 'entregado', 'source' => 'libre', 'user_id' => user()['id'] ?? null, 'created_at' => $now, 'sent_at' => $now]);
            continue;
        }
        $p = row('SELECT * FROM products WHERE id=? AND business_id=? AND active=1', [(int)($l['product_id'] ?? 0), $B['id']]);
        if (!$p || (!$p['available'] && !$ev) || ($source === 'qr' && !$p['in_menu'])) fail(($p ? $p['name'] : 'Un producto') . ' ya no está disponible.');
        $qty = $source === 'qr' ? (float)(int)num($l['qty'] ?? 0, 1, 50) : round(num($l['qty'] ?? 0, 0.01, 9999), 2);
        /* Con variantes, el precio, el costo y lo que descuenta de existencia salen de la variante */
        $vs = rows('SELECT * FROM product_variants WHERE product_id=? AND business_id=? AND active=1', [$p['id'], $B['id']]); $v = null; $units = 1;
        if ($vs) {
            foreach ($vs as $x) if ((int)$x['id'] === (int)($l['variant_id'] ?? 0)) $v = $x;
            if (!$v) fail('Elige una opción de ' . $p['name'] . '.');
            $units = (float)$v['units']; $p['cost'] = $v['cost'] === null ? $p['cost'] * $units : $v['cost']; $p['price'] = $v['price']; $p['name'] .= ', ' . $v['name'];
        }
        $g = (int)($l['guest_id'] ?? 0); if ($g && !in_array($g, $gs)) $g = 0;
        if (!$auto && $p['track_stock']) { $need[$p['id']] = ($need[$p['id']] ?? 0) + $qty * $units; if ($need[$p['id']] > $p['stock']) fail('Solo quedan ' . qty(max(0, $p['stock'])) . ' de ' . $p['name'] . '.'); }
        $id = ins('order_items', ['order_id' => $o['id'], 'product_id' => $p['id'], 'variant_id' => $v['id'] ?? null, 'units' => $units, 'guest_id' => $g ?: null, 'name' => $p['name'], 'qty' => $qty, 'price' => $p['price'], 'cost' => $p['cost'], 'notes' => cut($l['notes'] ?? '', 160), 'togo' => $source === 'staff' && !empty($l['togo']) ? 1 : 0, 'status' => $ev ? 'programado' : 'por_confirmar', 'source' => $source, 'user_id' => user()['id'] ?? null, 'created_at' => $now]);
        if ($auto && !$ev) accept_item($o, row('SELECT * FROM order_items WHERE id=?', [$id]), $now);
    }
    recalc($o['id']);
}
function accept_item($o, $it, $now = null) {
    if ($it['status'] !== 'por_confirmar') return;
    $k = $o['type'] !== 'evento' && val('SELECT kitchen FROM products WHERE id=?', [$it['product_id']]); // los eventos no pasan por cocina
    $s = stock_move($it['product_id'], -round($it['qty'] * $it['units'], 2), 'venta', 'Pedido #' . $o['number']);
    q('UPDATE order_items SET status=?, stocked=?, sent_at=? WHERE id=?', [$k ? 'pendiente' : 'entregado', $s ? 1 : 0, $now ?: date('Y-m-d H:i:s'), $it['id']]);
}
/* Quita un producto (o parte de su cantidad) y regresa la existencia. */
function cancel_item($o, $it, $qty = null) {
    if ($it['status'] === 'cancelado') return;
    $qty = $qty ? min($qty, (float)$it['qty']) : (float)$it['qty'];
    if ($it['stocked']) stock_move($it['product_id'], round($qty * $it['units'], 2), 'devolucion', 'Pedido #' . $o['number'], false);
    if ($qty < $it['qty']) q('UPDATE order_items SET qty=qty-? WHERE id=?', [$qty, $it['id']]);
    else q("UPDATE order_items SET status='cancelado' WHERE id=?", [$it['id']]);
}
function paid_cents($oid) { return cents(val("SELECT COALESCE(SUM(amount),0) FROM payments WHERE order_id=? AND status='confirmado'", [$oid])); }
function recalc($oid) {
    $sub = 0; foreach (rows("SELECT qty,price FROM order_items WHERE order_id=? AND status NOT IN ('cancelado','por_confirmar')", [$oid]) as $i) $sub += (int)round($i['qty'] * cents($i['price']));
    $disc = min($sub, cents(val('SELECT discount FROM orders WHERE id=?', [$oid]))); $extra = cents(val('SELECT COALESCE(SUM(amount),0) FROM order_charges WHERE order_id=?', [$oid])); $total = $sub - $disc + $extra;
    if ($total < paid_cents($oid)) fail('Ese cambio deja el total por debajo de lo que ya se pagó.');
    q('UPDATE orders SET subtotal=?, discount=?, charges=?, total=? WHERE id=?', [dec($sub), dec($disc), dec($extra), dec($total), $oid]);
    return $total;
}

/* Estado completo del pedido, con lo que debe cada persona. */
function order_state($oid) {
    global $B;
    $o = row('SELECT o.*, m.name mesa, c.name customer, c.nit customer_nit FROM orders o LEFT JOIN mesas m ON m.id=o.mesa_id LEFT JOIN customers c ON c.id=o.customer_id WHERE o.id=? AND o.business_id=?', [(int)$oid, $B['id']]);
    if (!$o) fail('No se encontró el pedido.');
    $items = rows("SELECT id,product_id,units,guest_id,name,qty,price,notes,togo,status,source FROM order_items WHERE order_id=? AND status<>'cancelado' ORDER BY id", [$o['id']]);
    $guests = rows('SELECT id,name,color FROM order_guests WHERE order_id=? ORDER BY id', [$o['id']]);
    $pays = rows("SELECT id,guest_id,amount,tip,method,reference,voucher,status,created_at FROM payments WHERE order_id=? AND status IN ('confirmado','pendiente') ORDER BY id", [$o['id']]);
    $gross = []; $wait = []; foreach ($guests as $g) { $gross[$g['id']] = 0; $wait[$g['id']] = 0; }
    $shared = 0; $swait = 0; $unc = 0;
    foreach ($items as &$i) {
        $c = (int)round($i['qty'] * cents($i['price'])); $i['total'] = $c / 100; $i['qty'] = (float)$i['qty']; $i['price'] = (float)$i['price']; $i['units'] = (float)$i['units']; $i['togo'] = (int)$i['togo'];
        $p = $i['status'] === 'por_confirmar'; if ($p) $unc += $c;
        if ($i['guest_id'] && isset($gross[$i['guest_id']])) { if ($p) $wait[$i['guest_id']] += $c; else $gross[$i['guest_id']] += $c; }
        else { if ($p) $swait += $c; else $shared += $c; }
    } unset($i);
    $even = array_map(function () { return 1; }, $gross); $sh = allocate($shared, $even); $sw = allocate($swait, $even);
    foreach ($gross as $k => $_) { $gross[$k] += $sh[$k]; $wait[$k] += $sw[$k]; }
    $total = cents($o['total']); $paid = 0; $pend = 0; $gp = [];
    foreach ($pays as &$x) { $a = cents($x['amount']); if ($x['status'] === 'confirmado') { $paid += $a; if ($x['guest_id']) $gp[$x['guest_id']] = ($gp[$x['guest_id']] ?? 0) + $a; } else $pend += $a; $x['amount'] = (float)$x['amount']; $x['tip'] = (float)$x['tip']; } unset($x);
    $left = max(0, $total - $paid); $net = allocate($total, $gross); $due = [];
    foreach ($net as $k => $n) $due[$k] = max(0, $n - ($gp[$k] ?? 0));
    if (array_sum($due) !== $left) $due = array_sum($due) ? allocate($left, $due) : $due; // pagos generales o de más se reparten entre los demás
    foreach ($guests as &$g) { $k = $g['id']; $g += ['share' => $net[$k] / 100, 'shared' => $sh[$k] / 100, 'paid' => ($gp[$k] ?? 0) / 100, 'adjust' => ($net[$k] - $gross[$k]) / 100, 'due' => $due[$k] / 100, 'waiting' => $wait[$k] / 100]; } unset($g);
    return ['id' => (int)$o['id'], 'number' => (int)$o['number'], 'type' => $o['type'], 'mesa_id' => $o['mesa_id'], 'mesa' => $o['mesa'], 'label' => $o['label'], 'status' => $o['status'], 'customer_id' => $o['customer_id'], 'customer' => $o['customer'], 'opened_at' => $o['opened_at'], 'split' => $o['split'] === null ? count($guests) > 1 : (bool)$o['split'],
        'items' => $items, 'guests' => $guests, 'payments' => $pays, 'subtotal' => (float)$o['subtotal'], 'discount' => (float)$o['discount'], 'charges' => array_map(function ($c) { return ['id' => (int)$c['id'], 'name' => $c['name'], 'amount' => (float)$c['amount']]; }, rows('SELECT id,name,amount FROM order_charges WHERE order_id=? ORDER BY id', [$o['id']])), 'total' => $total / 100, 'paid' => $paid / 100, 'pending' => $pend / 100, 'left' => $left / 100, 'unconfirmed' => $unc / 100, 'shared' => $shared / 100];
}

function add_guest($oid, $name, $token = '') {
    $name = cut($name, 40); if ($name === '') fail('Escribe un nombre.');
    $n = (int)val('SELECT COUNT(*) FROM order_guests WHERE order_id=?', [$oid]); if ($n >= 30) fail('Ya hay demasiadas personas en esta cuenta.');
    return ins('order_guests', ['order_id' => $oid, 'name' => $name, 'token' => $token, 'color' => $n % 8, 'created_at' => date('Y-m-d H:i:s')]);
}
/* Quita a una persona, solo si no tiene productos ni pagos */
function remove_guest($oid, $gid) {
    $g = row('SELECT * FROM order_guests WHERE id=? AND order_id=?', [$gid, $oid]); if (!$g) fail('Esa persona ya no está en la mesa.');
    if (val("SELECT 1 FROM order_items WHERE guest_id=? AND order_id=? AND status<>'cancelado' LIMIT 1", [$gid, $oid])) fail($g['name'] . ' ya tiene productos en la cuenta. Quítalos o pásalos a otra persona primero.');
    if (val("SELECT 1 FROM payments WHERE guest_id=? AND status IN ('confirmado','pendiente') LIMIT 1", [$gid])) fail($g['name'] . ' ya tiene pagos registrados.');
    q('UPDATE order_items SET guest_id=NULL WHERE guest_id=? AND order_id=?', [$gid, $oid]); q('DELETE FROM order_guests WHERE id=?', [$gid]);
}
/* Cuenta única o separada, con las personas de la mesa. $people: [{id?, name}]; las que no traen id se agregan. */
function set_accounts($oid, $split, $people, $rename = true) {
    if (!is_array($people)) $people = []; if (count($people) > 30) fail('Son demasiadas personas para una cuenta.');
    q('UPDATE orders SET split=? WHERE id=?', [$split ? 1 : 0, $oid]);
    foreach ($people as $x) {
        $n = cut($x['name'] ?? '', 40); $id = (int)($x['id'] ?? 0); if ($n === '') continue;
        if ($id) { if ($rename) q('UPDATE order_guests SET name=? WHERE id=? AND order_id=?', [$n, $id, $oid]); } else add_guest($oid, $n);
    }
}
/* Pasa un producto (o parte) a otra persona; 0 = compartido. $togo: 1 para llevar, 0 para la mesa, null sin cambio. */
function assign_item($o, $it, $guest, $qty = null, $togo = null) {
    $togo = $togo === null ? (int)$it['togo'] : ($togo ? 1 : 0);
    if ($guest && !val('SELECT 1 FROM order_guests WHERE id=? AND order_id=?', [$guest, $o['id']])) fail('Esa persona no está en la mesa.');
    $qty = $qty ? round($qty, 2) : (float)$it['qty'];
    if ($qty < $it['qty']) {
        q('UPDATE order_items SET qty=qty-? WHERE id=?', [$qty, $it['id']]);
        $n = $it; unset($n['id']); $n['qty'] = $qty; $n['guest_id'] = $guest ?: null; $n['togo'] = $togo; ins('order_items', $n);
    } else q('UPDATE order_items SET guest_id=?, togo=? WHERE id=?', [$guest ?: null, $togo, $it['id']]);
}
function order_item($o, $id) { $i = row("SELECT * FROM order_items WHERE id=? AND order_id=? AND status<>'cancelado'", [(int)$id, $o['id']]); if (!$i) fail('Ese producto ya no está en el pedido.'); return $i; }

function cash_session() { global $B; return row('SELECT * FROM cash_sessions WHERE business_id=? AND closed_at IS NULL ORDER BY id DESC LIMIT 1', [$B['id']]); }
/* Efectivo que debería haber en la caja */
function cash_expected($s) {
    $in = val("SELECT COALESCE(SUM(amount+tip),0) FROM payments WHERE cash_session_id=? AND method='efectivo' AND status='confirmado'", [$s['id']]);
    $out = val("SELECT COALESCE(SUM(amount),0) FROM expenses WHERE cash_session_id=? AND method='efectivo'", [$s['id']]);
    return cents($s['opening']) + cents($in) - cents($out);
}
function close_if_paid($o, $force = false) {
    if ($o['type'] === 'evento' && val('SELECT status FROM events WHERE order_id=?', [$o['id']]) !== 'entregado') { recalc($o['id']); if ($force) fail('El evento se cierra cuando lo marques como entregado.'); return false; }
    $total = recalc($o['id']); $paid = paid_cents($o['id']);
    if ($total > $paid || (!$paid && !$force)) return false;
    if (val("SELECT 1 FROM payments WHERE order_id=? AND status='pendiente' LIMIT 1", [$o['id']])) { if ($force) fail('Hay un voucher por revisar en este pedido.'); return false; }
    $c = row("SELECT SUM(status='por_confirmar') w, SUM(status NOT IN ('por_confirmar','cancelado')) n FROM order_items WHERE order_id=?", [$o['id']]);
    if ($c['w'] || !$c['n']) { if ($force) fail($c['w'] ? 'Hay productos por confirmar.' : 'El pedido no tiene productos.'); return false; }
    q("UPDATE orders SET status='cobrada', closed_at=NOW(), tip=(SELECT COALESCE(SUM(tip),0) FROM payments WHERE order_id=? AND status='confirmado') WHERE id=?", [$o['id'], $o['id']]);
    q("UPDATE order_items SET status='entregado' WHERE order_id=? AND status IN ('pendiente','preparando','listo')", [$o['id']]); // al cobrar sale de cocina
    close_calls($o);
    return true;
}
function pay_order($o, $d) {
    global $B;
    $st = order_state($o['id']); $left = cents($st['left']); $amt = cents($d['amount'] ?? 0); $tip = cents($d['tip'] ?? 0);
    if ($amt <= 0) fail('El monto debe ser mayor a cero.');
    if ($amt > $left) fail('El monto es mayor a lo que falta por pagar (' . money($left / 100) . ').');
    if ($tip < 0 || $tip > 10000000) fail('Revisa la propina.');
    $m = isset(METHODS[$d['method'] ?? '']) ? $d['method'] : 'efectivo'; $status = $d['status'] ?? 'confirmado';
    if ($status === 'confirmado' && $amt === $left) {
        if ($st['unconfirmed'] > 0) fail('Hay productos por confirmar. Acéptalos o recházalos antes de cobrar todo.');
        if ($st['pending'] > 0) fail('Hay un voucher por revisar en este pedido. Revísalo antes de cobrar el resto.');
    }
    $g = (int)($d['guest_id'] ?? 0); if ($g && !val('SELECT 1 FROM order_guests WHERE id=? AND order_id=?', [$g, $o['id']])) $g = 0;
    $rec = null; if ($m === 'efectivo' && ($d['received'] ?? '') !== '') { $rec = cents($d['received']); if ($rec < $amt + $tip) fail('El efectivo recibido no alcanza.'); }
    $cs = $status === 'confirmado' ? cash_session() : null;
    $id = ins('payments', ['business_id' => $B['id'], 'order_id' => $o['id'], 'guest_id' => $g ?: null, 'cash_session_id' => $cs['id'] ?? null, 'amount' => dec($amt), 'tip' => dec($tip), 'received' => $rec === null ? null : dec($rec), 'method' => $m, 'reference' => cut($d['reference'] ?? '', 80), 'voucher' => $d['voucher'] ?? null, 'status' => $status, 'user_id' => user()['id'] ?? null, 'created_at' => date('Y-m-d H:i:s')]);
    return ['payment_id' => $id, 'change' => $rec === null ? 0 : ($rec - $amt - $tip) / 100, 'closed' => $status === 'confirmado' && close_if_paid($o)];
}
/* Un pedido sin mesa que quedó sin productos ni pagos deja de existir para el personal. Solo se ve en Reportes, Anuladas. */
function discard_if_empty($o) {
    if ($o['mesa_id'] || $o['type'] === 'evento' || val("SELECT 1 FROM order_items WHERE order_id=? AND status<>'cancelado' LIMIT 1", [$o['id']]) || val("SELECT 1 FROM payments WHERE order_id=? AND status IN ('confirmado','pendiente') LIMIT 1", [$o['id']])) return false;
    q("UPDATE orders SET status='descartada', subtotal=0, discount=0, charges=0, total=(SELECT COALESCE(SUM(qty*price),0) FROM order_items WHERE order_id=?), void_reason='Descartada antes de cobrar', closed_at=NOW() WHERE id=?", [$o['id'], $o['id']]); close_calls($o); return true;
}
function void_order($o, $reason) {
    foreach (rows("SELECT * FROM order_items WHERE order_id=? AND status<>'cancelado'", [$o['id']]) as $i) {
        if ($i['stocked']) stock_move($i['product_id'], round($i['qty'] * $i['units'], 2), 'devolucion', 'Anulación #' . $o['number'], false);
        q("UPDATE order_items SET stocked=0, status=IF(status IN ('pendiente','preparando','listo','por_confirmar'),'cancelado',status) WHERE id=?", [$i['id']]);
    }
    q("UPDATE payments SET status='anulado' WHERE order_id=?", [$o['id']]);
    q("UPDATE orders SET status='anulada', void_reason=?, closed_at=NOW() WHERE id=?", [cut($reason, 255), $o['id']]);
    close_calls($o);
}
