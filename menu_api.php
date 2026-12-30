<?php
/* API pública del menú QR. La persona se identifica con una cookie secreta; solo puede tocar su propia mesa. */
define('JSON_API', 1);
require __DIR__ . '/app/boot.php'; require __DIR__ . '/app/orders.php';
session_write_close();
$M = preg_match('/^[0-9a-f]{32}$/', g('t')) ? row('SELECT * FROM mesas WHERE token=? AND active=1', [g('t')]) : null; $B = $M ? row('SELECT * FROM businesses WHERE id=?', [$M['business_id']]) : null;
if (!$B || !membership_ok($B)) fail('El menú no está disponible.');
$a = g('a'); if ($a !== 'state') { if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail('Solicitud no válida.'); csrf_check(); }
$tk = $_COOKIE['mesa_yo'] ?? ''; $me = null;
if (is_string($tk) && preg_match('/^[0-9a-f]{32}$/', $tk)) {
    $me = row("SELECT g.*, o.mesa_id, o.status ostatus FROM order_guests g JOIN orders o ON o.id=g.order_id WHERE g.token=? AND o.business_id=? ORDER BY g.id DESC LIMIT 1", [$tk, $B['id']]);
    if ($me && (int)$me['mesa_id'] !== (int)$M['id'] && strtotime($me['created_at']) < time() - 6 * 3600) $me = null;
    /* Al escanear de nuevo, una cuenta ya cobrada no se muestra: la visita empieza de cero */
    if ($me && $a === 'state' && g('nuevo') && $me['ostatus'] !== 'abierta') $me = null;
}
function guest_state() {
    global $me, $M;
    if (!$me) { /* antes de unirse: quiénes ya están anotados sin teléfono, para que elija su nombre */
        $o = val("SELECT id FROM orders WHERE mesa_id=? AND status='abierta' ORDER BY id LIMIT 1", [$M['id']]);
        return ['me' => null, 'order' => null, 'first' => !$o || !val('SELECT 1 FROM order_guests WHERE order_id=? LIMIT 1', [$o]), 'people' => $o ? rows("SELECT id,name FROM order_guests WHERE order_id=? AND token='' ORDER BY id", [$o]) : []];
    }
    $s = order_state($me['order_id']); unset($s['customer_id'], $s['customer'], $s['label']);
    $phones = array_column(rows("SELECT id FROM order_guests WHERE order_id=? AND token<>''", [$me['order_id']]), 'id');
    foreach ($s['guests'] as &$g) $g['phone'] = in_array($g['id'], $phones); unset($g);
    foreach ($s['payments'] as &$p) { $p['mine'] = (int)$p['guest_id'] === (int)$me['id']; unset($p['voucher'], $p['reference']); } unset($p);
    return ['me' => (int)$me['id'], 'order' => $s];
}
/* Puede mover o quitar lo suyo, lo compartido y lo de quien no tiene teléfono en la mesa */
function mine($i) { global $me; return !$i['guest_id'] || (int)$i['guest_id'] === (int)$me['id'] || val('SELECT token FROM order_guests WHERE id=?', [$i['guest_id']]) === ''; }
if ($a === 'state') out(guest_state());
if ($a === 'join') {
    if (!$B['qr_orders']) fail('Aquí los pedidos se hacen con el mesero.');
    if ($me && $me['ostatus'] === 'abierta') out(guest_state());
    throttle('unir' . $M['id'], 25, 600);
    $tk = token(); $gid = tx(function () use ($M, $tk) {
        $oid = mesa_order($M['id']); $c = (int)p('claim');
        if ($c) { if (!q("UPDATE order_guests SET token=? WHERE id=? AND order_id=? AND token=''", [$tk, $c, $oid])->rowCount()) fail('Ese nombre ya lo tomó otra persona. Escribe el tuyo.'); return $c; }
        $first = !val('SELECT 1 FROM order_guests WHERE order_id=? LIMIT 1', [$oid]); $g = add_guest($oid, p('name'), $tk);
        if ($first && isset($_POST['split'])) set_accounts($oid, p('split') === '1', p('split') === '1' ? array_map(function ($x) { return ['name' => is_array($x) && is_string($x['name'] ?? null) ? $x['name'] : '']; }, array_slice(json_decode(p('people', '[]'), true) ?: [], 0, 29)) : []);
        return $g;
    });
    setcookie('mesa_yo', $tk, ['expires' => time() + 86400, 'path' => base_path(), 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax']);
    $me = row('SELECT * FROM order_guests WHERE id=?', [$gid]); out(guest_state());
}
if ($a === 'call') { /* también sirve sin haberse unido */
    throttle('llamar' . $M['id'], 12, 300, 'Ya avisamos al personal. Espera un momento.');
    $k = p('kind') === 'cuenta' ? 'cuenta' : 'mesero'; $mesa = $me && $me['ostatus'] === 'abierta' && $me['mesa_id'] ? $me['mesa_id'] : $M['id']; $det = ''; if ($k === 'cuenta' && $me) { $ms = METHODS[p('method')] ?? ''; $det = trim($me['name'] . (p('scope') === 'all' ? ', toda la mesa' : ', su parte') . ($ms ? ', ' . mb_strtolower($ms) : '')); }
    tx(function () use ($k, $mesa, $det, $B, $me) { row('SELECT id FROM mesas WHERE id=? FOR UPDATE', [$mesa]); if ((int)val('SELECT COUNT(*) FROM calls WHERE mesa_id=? AND done=0', [$mesa]) >= 8 || val('SELECT 1 FROM calls WHERE mesa_id=? AND kind=? AND detail=? AND done=0', [$mesa, $k, $det])) return; $cid = ins('calls', ['business_id' => $B['id'], 'mesa_id' => $mesa, 'order_id' => $me['order_id'] ?? null, 'kind' => $k, 'detail' => cut($det, 160), 'created_at' => date('Y-m-d H:i:s')]); notify($k, val('SELECT name FROM mesas WHERE id=?', [$mesa]) . ($k === 'cuenta' ? ' pide la cuenta' : ' llama al mesero'), $det ?: ($me['name'] ?? ''), $me && $me['ostatus'] === 'abierta' ? (int)$me['order_id'] : null, $mesa, $cid); }); out([]);
}
if (!$me) fail('Escribe tu nombre para unirte a la mesa.');
$oid = (int)$me['order_id'];
if ($a === 'order') throttle('pedir' . $me['id'], 15, 300); elseif ($a === 'pay') throttle('pagar' . $me['id'], 6, 600); else throttle('editar' . $me['id'], 80, 300);
switch ($a) {
case 'order':
    if (!$B['qr_orders']) fail('Aquí los pedidos se hacen con el mesero.');
    tx(function () use ($oid, $B, $me) { $o = order_open($oid); if ((int)val("SELECT COUNT(*) FROM order_items WHERE order_id=? AND status='por_confirmar'", [$oid]) > 60) fail('Espera a que confirmen tu pedido anterior.'); $ls = json_decode(p('lines'), true); $mx = (int)val('SELECT COALESCE(MAX(id),0) FROM order_items WHERE order_id=?', [$oid]); add_items($o, $ls, 'qr', (bool)$B['qr_auto']); notify('pedido', (val('SELECT name FROM mesas WHERE id=?', [(int)$o['mesa_id']]) ?: 'QR') . ': pedido nuevo', $me['name'] . ': ' . implode(', ', array_map(function ($i) { return qty($i['qty']) . ' ' . $i['name']; }, rows('SELECT name,qty FROM order_items WHERE order_id=? AND id>? ORDER BY id', [$oid, $mx]))), $oid, $o['mesa_id']); }); break;
case 'person': tx(function () use ($oid) { order_open($oid); q('UPDATE orders SET split=1 WHERE id=?', [$oid]); add_guest($oid, p('name')); }); break;
case 'person_remove': tx(function () use ($oid) { order_open($oid); $g = (int)p('guest_id'); if (val('SELECT token FROM order_guests WHERE id=? AND order_id=?', [$g, $oid]) !== '') fail('Esa persona está usando su teléfono. Pide ayuda al personal para quitarla.'); remove_guest($oid, $g); }); break;
case 'accounts': tx(function () use ($oid) { order_open($oid); set_accounts($oid, p('split') === '1', json_decode(p('people', '[]'), true), false); }); break;
case 'assign': tx(function () use ($oid) { $o = order_open($oid); $i = order_item($o, p('item_id')); if (!mine($i)) fail('Solo esa persona puede cambiar lo que pidió.'); $g = (int)p('guest_id'); if ($g && $g !== (int)$GLOBALS['me']['id'] && val('SELECT token FROM order_guests WHERE id=? AND order_id=?', [$g, $oid]) !== '') fail('Esa persona debe agregarlo desde su teléfono.'); assign_item($o, $i, $g); }); break;
case 'cancel': tx(function () use ($oid) { $o = order_open($oid); $i = order_item($o, p('item_id')); if ($i['status'] !== 'por_confirmar') fail('Ya fue confirmado. Pide ayuda al mesero para quitarlo.'); if (!mine($i)) fail('Solo esa persona puede quitar lo que pidió.'); cancel_item($o, $i); recalc($oid); }); break;
case 'pay':
    if (!$B['qr_voucher']) fail('Este negocio no recibe vouchers desde el menú.');
    $f = upload('voucher', 'private', 1600); if (!$f) fail('Adjunta la foto del voucher.');
    try { tx(function () use ($oid, $f, $me) {
        $o = order_open($oid); $s = order_state($oid); if ($s['unconfirmed'] > 0) fail('Espera a que confirmen tu pedido antes de pagar.');
        if ($s['pending'] > 0 && (p('scope') === 'all' || array_filter($s['payments'], function ($p) use ($me) { return $p['status'] === 'pendiente' && (!$p['guest_id'] || (int)$p['guest_id'] === (int)$me['id']); }))) fail('Ya hay un voucher en revisión.');
        $amt = $s['left']; if (p('scope') !== 'all') foreach ($s['guests'] as $g) if ((int)$g['id'] === (int)$me['id']) $amt = $g['due'];
        pay_order($o, ['amount' => $amt, 'tip' => p('tip') ?: 0, 'method' => 'transferencia', 'reference' => p('reference'), 'voucher' => $f, 'guest_id' => p('scope') === 'all' ? 0 : $me['id'], 'status' => 'pendiente']);
        notify('voucher', (val('SELECT name FROM mesas WHERE id=?', [(int)$o['mesa_id']]) ?: 'QR') . ': voucher por revisar', $me['name'] . ', ' . money($amt + (float)(p('tip') ?: 0)), $oid, $o['mesa_id']);
    }); } catch (Throwable $e) { drop_file($f, 'private'); throw $e; } break;
default: fail('Acción no válida.');
}
out(guest_state());
