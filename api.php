<?php
/* API del panel: mesas, pedidos, cocina y cobros. */
define('JSON_API', 1);
require __DIR__ . '/app/boot.php';
require __DIR__ . '/app/events.php';
if (!user()) { http_response_code(401); out(['ok' => false, 'error' => 'Tu sesión terminó. Vuelve a entrar.', 'login' => true]); }
$B = business(); if (!$B) fail('Elige un negocio.');
if (!is_super() && !membership_ok($B)) fail('La membresía está vencida.');
$a = g('a'); $gets = ['mesas', 'order', 'kitchen', 'alerts', 'event_chat'];
if (!in_array($a, $gets, true)) { if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail('Solicitud no válida.'); csrf_check(); }
$bid = $B['id']; $oid = (int)p('order_id', 0);
if ($a === 'push_sub') { /* este dispositivo recibe avisos para el usuario que está dentro */
    $e = p('endpoint'); if (is_super()) fail('Entra con un usuario del negocio.'); if (!push_host_ok($e) || strlen($e) > 2000 || strlen(unb64u(p('p256dh'))) !== 65 || strlen(unb64u(p('auth'))) !== 16) fail('Este navegador no es compatible con las notificaciones.');
    $h = hash('sha256', $e); q('DELETE FROM push_subs WHERE hash=?', [$h]); ins('push_subs', ['business_id' => $bid, 'user_id' => user()['id'], 'hash' => $h, 'endpoint' => $e, 'p256dh' => p('p256dh'), 'auth' => p('auth'), 'created_at' => date('Y-m-d H:i:s')]); $_SESSION['push'] = $h; out([]);
}
if ($a === 'push_unsub') { q('DELETE FROM push_subs WHERE hash=? AND user_id=?', [hash('sha256', p('endpoint')), user()['id']]); unset($_SESSION['push']); out([]); }
session_write_close(); // las consultas periódicas no deben bloquear otras pestañas

/* Un evento se maneja en su pantalla: aquí solo se editan sus productos y se cobra */
if ($oid && !in_array($a, ['send', 'item_cancel', 'order_edit', 'charge_add', 'charge_del', 'pay'], true) && val("SELECT 1 FROM orders WHERE id=? AND business_id=? AND type='evento'", [$oid, $bid])) fail('Esto se hace desde la pantalla del evento.');
if ($a === 'pay' && val("SELECT 1 FROM events WHERE order_id=? AND business_id=? AND status='pendiente'", [$oid, $bid])) fail('Confirma el evento antes de registrar pagos.');

switch ($a) {
case 'alerts': events_remind($B); out(alerts_feed());
case 'alert_done': /* 0 = todos los que puede ver */
    $ks = []; foreach (ALERT_KINDS as $n => $x) if (can($x[0])) $ks[] = $n; if (!$ks) out([]); $in = implode(',', array_fill(0, count($ks), '?')); $id = (int)p('id');
    q("UPDATE calls c JOIN alerts x ON x.call_id=c.id SET c.done=1 WHERE x.business_id=? AND x.done=0 AND x.kind IN ($in)" . ($id ? ' AND x.id=' . $id : ''), array_merge([$bid], $ks)); alerts_done("kind IN ($in)" . ($id ? ' AND id=' . $id : ''), $ks); out([]);
case 'event_chat': case 'event_msg': /* mensajes con el cliente de una cotización; solo el propietario */
    if (!is_owner()) fail('Tu usuario no tiene permiso para esto.'); $e = own('events', g('id')); if ($a === 'event_msg') event_say($e, 'negocio', p('body')); out(['msgs' => event_msgs($e, 'negocio')]);
case 'mesas':
    need('mesas');
    $ord = []; $loose = [];
    foreach (rows("SELECT o.id,o.number,o.type,o.mesa_id,o.label,o.total,o.opened_at,
        (SELECT COUNT(*) FROM order_guests g WHERE g.order_id=o.id) guests,
        (SELECT COUNT(*) FROM order_items i WHERE i.order_id=o.id AND i.status='por_confirmar') waiting,
        (SELECT COUNT(*) FROM order_items i WHERE i.order_id=o.id AND i.status='listo') ready,
        (SELECT COUNT(*) FROM payments p WHERE p.order_id=o.id AND p.status='pendiente') vouchers,
        (SELECT COALESCE(SUM(p.amount),0) FROM payments p WHERE p.order_id=o.id AND p.status='confirmado') paid
        FROM orders o WHERE o.business_id=? AND o.status='abierta' AND o.type<>'evento' ORDER BY o.id", [$bid]) as $o) {
        $o['mins'] = max(0, (int)floor((time() - strtotime($o['opened_at'])) / 60)); $o['total'] = (float)$o['total']; $o['paid'] = (float)$o['paid'];
        if ($o['mesa_id']) $ord[$o['mesa_id']] = $o; else $loose[] = $o;
    }
    $calls = rows('SELECT c.id,c.mesa_id,c.kind,c.detail,c.created_at,m.name mesa FROM calls c JOIN mesas m ON m.id=c.mesa_id WHERE c.business_id=? AND c.done=0 ORDER BY c.id', [$bid]);
    out(['areas' => rows('SELECT id,name FROM areas WHERE business_id=? ORDER BY sort,id', [$bid]),
        'mesas' => array_map(function ($m) use ($ord) { $m['order'] = $ord[$m['id']] ?? null; return $m; }, rows('SELECT id,area_id,name,capacity,shape FROM mesas WHERE business_id=? AND active=1 ORDER BY sort,id', [$bid])),
        'loose' => $loose, 'calls' => $calls]);
case 'order': need('orden'); order_guard(g('id')); out(['order' => order_state((int)g('id'))]);
case 'open': need('orden'); out(['id' => tx(function () { return mesa_order((int)p('mesa_id')); })]);
case 'start': /* abrir mesa con sus personas; si ya estaba ocupada solo devuelve su pedido */
    need('orden');
    $r = tx(function () {
        $id = mesa_order((int)p('mesa_id'), false); if ($id) return [$id, true];
        $id = mesa_order((int)p('mesa_id')); set_accounts($id, p('split') === '1', json_decode(p('people', '[]'), true)); return [$id, false];
    });
    out(['order' => order_state($r[0]), 'busy' => $r[1]]);
case 'accounts': need('orden'); tx(function () use ($oid) { order_open($oid); set_accounts($oid, p('split') === '1', json_decode(p('people', '[]'), true)); }); out(['order' => order_state($oid)]);
case 'send':
    need('orden');
    $id = tx(function () use ($oid) {
        if ($oid) $o = order_open($oid);
        else { $t = p('type') === 'llevar' ? 'llevar' : 'mostrador'; $o = order_open(order_create($t, null, p('label'))); }
        add_items($o, json_decode(p('lines'), true), 'staff', true); return $o['id'];
    });
    out(['order' => order_state($id)]);
case 'confirm': /* aceptar o rechazar lo que pidieron por QR */
    need('orden');
    $r = tx(function () use ($oid) {
        $o = order_open($oid); $ids = array_map('intval', json_decode(p('items', '[]'), true) ?: []); $yes = p('yes') === '1';
        foreach (rows("SELECT * FROM order_items WHERE order_id=? AND status='por_confirmar' ORDER BY id", [$oid]) as $i) if (in_array((int)$i['id'], $ids, true)) { if ($yes) accept_item($o, $i); else cancel_item($o, $i); }
        if (!val("SELECT 1 FROM order_items WHERE order_id=? AND status='por_confirmar' LIMIT 1", [$oid])) alerts_done("kind='pedido' AND order_id=?", [$oid]);
        recalc($oid); return close_if_paid($o);
    });
    out(['order' => order_state($oid), 'closed' => $r]);
case 'item_cancel':
    need('orden');
    $r = tx(function () use ($oid) {
        $o = order_open($oid); $i = order_item($o, p('item_id'));
        if (!in_array($i['status'], ['por_confirmar', 'pendiente'], true) && !can('cobrar')) fail('Ya se preparó. Pide a caja que lo quite.');
        cancel_item($o, $i, p('qty') !== '' ? num(p('qty'), 0.01) : null); if (discard_if_empty($o)) return true; recalc($oid); close_if_paid($o); return false;
    });
    out(['order' => order_state($oid), 'discarded' => $r]);
case 'discard': /* venta para llevar que el cliente ya no quiso, antes de cobrar */
    need('orden');
    tx(function () use ($oid) {
        $o = order_open($oid); if ($o['mesa_id']) fail('Este pedido es de una mesa. Usa Liberar mesa.'); if (paid_cents($oid)) fail('Esta venta ya tiene pagos. Usa Anular pedido.');
        foreach (rows("SELECT * FROM order_items WHERE order_id=? AND status<>'cancelado'", [$oid]) as $i) { if (!in_array($i['status'], ['por_confirmar', 'pendiente'], true) && !can('cobrar')) fail('Ya se preparó. Pide a caja que la descarte.'); cancel_item($o, $i); }
        if (!discard_if_empty($o)) fail('No se pudo descartar la venta.');
    });
    out(['order' => order_state($oid), 'discarded' => true]);
case 'item_assign':
    need('orden');
    tx(function () use ($oid) { $o = order_open($oid); $i = order_item($o, p('item_id')); assign_item($o, $i, isset($_POST['guest_id']) ? (int)p('guest_id') : (int)$i['guest_id'], p('qty') !== '' ? num(p('qty'), 0.01) : null, isset($_POST['togo']) ? p('togo') === '1' : null); });
    out(['order' => order_state($oid)]);
case 'item_served':
    need('orden');
    tx(function () use ($oid) { order_lock($oid); $i = (int)p('item_id'); q("UPDATE order_items SET status='entregado' WHERE order_id=? AND status='listo'" . ($i ? ' AND id=' . $i : ''), [$oid]); alerts_done("kind='listo' AND order_id=?", [$oid]); });
    out(['order' => order_state($oid)]);
case 'guest_add': need('orden'); $gid = tx(function () use ($oid) { $o = order_open($oid); q('UPDATE orders SET split=1 WHERE id=?', [$oid]); return add_guest($o['id'], p('name')); }); out(['guest_id' => $gid, 'order' => order_state($oid)]);
case 'guest_edit':
    need('orden');
    tx(function () use ($oid) {
        $o = order_open($oid); $gid = (int)p('guest_id'); if (!val('SELECT 1 FROM order_guests WHERE id=? AND order_id=?', [$gid, $oid])) fail('Esa persona no está en la mesa.');
        if (p('remove') === '1') {
            remove_guest($oid, $gid);
        } else { $n = cut(p('name'), 40); if ($n === '') fail('Escribe un nombre.'); q('UPDATE order_guests SET name=? WHERE id=?', [$n, $gid]); }
    });
    out(['order' => order_state($oid)]);
case 'order_edit':
    need('orden');
    $r = tx(function () use ($oid) {
        $o = order_open($oid);
        if (isset($_POST['label'])) q('UPDATE orders SET label=? WHERE id=?', [cut(p('label'), 80), $oid]);
        if (isset($_POST['customer_id'])) { $c = (int)p('customer_id'); if ($c) own('customers', $c); q('UPDATE orders SET customer_id=? WHERE id=?', [$c ?: null, $oid]); }
        if (isset($_POST['discount'])) {
            need('cobrar'); $v = num(p('discount')); if (p('kind') === 'pct') { if ($v > 100) fail('El descuento no puede pasar de 100%.'); $v = $o['subtotal'] * $v / 100; }
            q('UPDATE orders SET discount=? WHERE id=?', [dec(cents($v)), $oid]); return close_if_paid($o);
        }
        return false;
    });
    out(['order' => order_state($oid), 'closed' => $r]);
case 'charge_add': /* empaque, domicilio, recargo... en monto fijo o % del consumo ya con descuento */
    need('cobrar');
    tx(function () use ($oid) {
        $o = order_open($oid); $n = cut(p('name'), 60); if ($n === '') fail('Escribe el nombre del cargo.'); $v = num(p('amount'));
        if ((int)val('SELECT COUNT(*) FROM order_charges WHERE order_id=?', [$oid]) >= 20) fail('Este pedido ya tiene demasiados cargos.');
        if (p('kind') === 'pct') { if ($v > 100) fail('El cargo no puede pasar de 100%.'); $v = ($o['subtotal'] - $o['discount']) * $v / 100; }
        if (cents($v) <= 0) fail('El cargo debe ser mayor a cero.');
        ins('order_charges', ['order_id' => $oid, 'name' => $n, 'amount' => dec(cents($v)), 'user_id' => user()['id'], 'created_at' => date('Y-m-d H:i:s')]); recalc($oid);
    });
    out(['order' => order_state($oid)]);
case 'charge_del':
    need('cobrar');
    $r = tx(function () use ($oid) { $o = order_open($oid); q('DELETE FROM order_charges WHERE id=? AND order_id=?', [(int)p('charge_id'), $oid]); return close_if_paid($o); });
    out(['order' => order_state($oid), 'closed' => $r]);
case 'customer_add':
    need('orden'); if (p('name') === '') fail('Escribe el nombre del cliente.');
    out(['id' => ins('customers', ['business_id' => $bid, 'name' => cut(p('name'), 120), 'nit' => cut(p('nit'), 30), 'phone' => cut(p('phone'), 40), 'created_at' => date('Y-m-d H:i:s')])]);
case 'move': /* cambiar de mesa, o unir si la otra está ocupada */
    need('orden');
    $id = tx(function () use ($oid, $B) {
        $to = (int)p('mesa_id'); $o = order_open($oid); if ((int)$o['mesa_id'] === $to) fail('El pedido ya está en esa mesa.');
        $dest = mesa_order($to, false);
        if (!$dest) { q("UPDATE orders SET mesa_id=?, type='mesa' WHERE id=?", [$to, $oid]); q('UPDATE calls SET mesa_id=? WHERE order_id=? AND done=0', [$to, $oid]); q('UPDATE alerts SET mesa_id=? WHERE order_id=? AND done=0', [$to, $oid]); return $oid; }
        $d = order_open($dest); $n = (int)val('SELECT COUNT(*) FROM order_guests WHERE order_id=?', [$dest]);
        foreach (rows('SELECT id FROM order_guests WHERE order_id=? ORDER BY id', [$oid]) as $g) q('UPDATE order_guests SET order_id=?, color=? WHERE id=?', [$dest, $n++ % 8, $g['id']]);
        if ($o['split'] || $d['split']) q('UPDATE orders SET split=1 WHERE id=?', [$dest]);
        q('UPDATE order_items SET order_id=? WHERE order_id=?', [$dest, $oid]); q('UPDATE payments SET order_id=? WHERE order_id=?', [$dest, $oid]); q('UPDATE order_charges SET order_id=? WHERE order_id=?', [$dest, $oid]);
        foreach (['calls', 'alerts'] as $t) q("UPDATE $t SET order_id=?, mesa_id=? WHERE order_id=? AND done=0", [$dest, $to, $oid]);
        q('UPDATE orders SET discount=? WHERE id=?', [dec(cents($d['discount']) + cents($o['discount'])), $dest]);
        q("UPDATE orders SET status='anulada', subtotal=0, discount=0, charges=0, total=0, void_reason=?, closed_at=NOW() WHERE id=?", ['Unido al pedido #' . $d['number'], $oid]);
        recalc($dest); return $dest;
    });
    out(['order' => order_state($id)]);
case 'pay':
    need('cobrar'); $f = upload('voucher', 'private', 1600);
    alerts_done("kind='evento' AND order_id=? AND (title LIKE '%cobrar%' OR title LIKE '%atrasado%' OR title LIKE '%saldo%')", [$oid]);
    $r = tx(function () use ($oid, $f) { $o = order_open($oid); if (p('free') === '1') return ['closed' => close_if_paid($o, true), 'change' => 0]; return pay_order($o, ['voucher' => $f] + array_intersect_key($_POST, array_flip(['amount', 'tip', 'method', 'reference', 'received', 'guest_id']))); });
    out($r + ['order' => order_state($oid)]);
case 'pay_review': /* voucher enviado por el cliente */
    need('cobrar');
    $r = tx(function () use ($oid) {
        $o = order_open($oid); $x = row("SELECT * FROM payments WHERE id=? AND order_id=? AND status='pendiente'", [(int)p('payment_id'), $oid]); if (!$x) fail('Ese pago ya fue revisado.'); alerts_done("kind='voucher' AND order_id=?", [$oid]);
        if (p('yes') !== '1') { q("UPDATE payments SET status='rechazado', user_id=? WHERE id=?", [user()['id'], $x['id']]); return false; }
        $left = cents(order_state($oid)['left']); $amt = cents($x['amount']); $tip = cents($x['tip']); if ($amt > $left) { $tip += $amt - $left; $amt = $left; }
        q("UPDATE payments SET status='confirmado', amount=?, tip=?, user_id=?, cash_session_id=? WHERE id=?", [dec($amt), dec($tip), user()['id'], cash_session()['id'] ?? null, $x['id']]);
        return close_if_paid($o);
    });
    out(['order' => order_state($oid), 'closed' => $r]);
case 'void':
    need('orden'); order_guard($oid);
    tx(function () use ($oid) {
        $o = order_lock($oid); if ($o['status'] === 'anulada') fail('Este pedido ya está anulado.');
        $has = val("SELECT 1 FROM order_items WHERE order_id=? AND status NOT IN ('cancelado','por_confirmar') LIMIT 1", [$oid]) || paid_cents($oid);
        if ($has) { need('cobrar'); if (p('reason') === '') fail('Escribe el motivo.'); }
        if ($o['status'] === 'cobrada' && !can('anular')) fail('Tu usuario no puede anular ventas cobradas.');
        void_order($o, p('reason') ?: 'Mesa liberada sin consumo');
    });
    out([]);
case 'call_done': need('mesas'); q('UPDATE calls SET done=1 WHERE id=? AND business_id=?', [(int)p('id'), $bid]); alerts_done('call_id=?', [(int)p('id')]); out([]);
case 'kitchen':
    need('cocina');
    out(['items' => rows("SELECT i.id,i.order_id,i.name,i.qty,i.notes,i.togo,i.status,i.sent_at,o.number,o.type,o.label,m.name mesa,g.name guest, TIMESTAMPDIFF(MINUTE,i.sent_at,NOW()) mins
        FROM order_items i JOIN orders o ON o.id=i.order_id LEFT JOIN mesas m ON m.id=o.mesa_id LEFT JOIN order_guests g ON g.id=i.guest_id
        WHERE o.business_id=? AND o.status='abierta' AND i.status IN ('pendiente','preparando','listo') AND o.type<>'evento' AND i.sent_at>DATE_SUB(NOW(),INTERVAL 18 HOUR) ORDER BY i.sent_at,i.id", [$bid])]);
case 'kitchen_set':
    need('cocina'); $s = p('status'); if (!in_array($s, ['pendiente', 'preparando', 'listo', 'entregado'], true)) fail('Estado no válido.');
    $ids = array_slice(array_map('intval', json_decode(p('items', '[]'), true) ?: []), 0, 200); if (!$ids) out([]);
    tx(function () use ($ids, $s, $bid) {
        $in = implode(',', $ids); $rs = rows("SELECT i.id,i.name,i.qty,i.status,o.id oid,o.mesa_id,COALESCE(m.name,NULLIF(o.label,''),CONCAT('Pedido #',o.number)) t FROM order_items i JOIN orders o ON o.id=i.order_id LEFT JOIN mesas m ON m.id=o.mesa_id WHERE i.id IN ($in) AND o.business_id=? AND o.type<>'evento' AND i.status IN ('pendiente','preparando','listo')", [$bid]); $new = [];
        foreach ($rs as $x) { q('UPDATE order_items SET status=? WHERE id=?', [$s, $x['id']]); if ($s === 'listo' && $x['status'] !== 'listo') $new[$x['oid']][] = $x; if ($s === 'entregado') alerts_done("kind='listo' AND order_id=?", [$x['oid']]); }
        foreach ($new as $o => $l) notify('listo', $l[0]['t'] . ': listo para servir', implode(', ', array_map(function ($x) { return qty($x['qty']) . ' ' . $x['name']; }, $l)), $o, $l[0]['mesa_id']);
    });
    out([]);
}
fail('Acción no válida.');
