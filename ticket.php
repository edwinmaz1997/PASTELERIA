<?php
/* Ticket térmico: cuenta completa o la de una persona (&g=) */
require __DIR__ . '/app/boot.php'; require __DIR__ . '/app/orders.php';
$B = business(); if (!user() || !$B) go('index.php'); need('orden');
$s = order_state((int)g('id')); $gid = (int)g('g'); $G = null; foreach ($s['guests'] as $x) if ((int)$x['id'] === $gid) $G = $x;
$w = (int)$B['ticket_width'] === 58 ? 58 : 80; $o = row('SELECT o.*, u.name un FROM orders o LEFT JOIN users u ON u.id=o.user_id WHERE o.id=?', [$s['id']]);
$items = array_filter($s['items'], function ($i) use ($G) { return $i['status'] !== 'por_confirmar' && (!$G || (int)$i['guest_id'] === (int)$G['id']); });
$L = function ($a, $b, $c = '') { return "<div class=\"l $c\"><span>" . h($a) . '</span><span>' . h($b) . '</span></div>'; };
?><!doctype html><html lang="es"><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>Ticket <?= $s['number'] ?></title><style>@page{size:<?= $w ?>mm auto;margin:0}*{box-sizing:border-box}body{font:<?= $w === 58 ? 11 : 12.5 ?>px/1.35 Arial,sans-serif;width:<?= $w ?>mm;margin:0 auto;padding:4mm 3mm;color:#000}h1{font-size:1.35em;margin:0}.c{text-align:center}.l{display:flex;justify-content:space-between;gap:8px}.l span:last-child{white-space:nowrap}hr{border:0;border-top:1px dashed #000;margin:6px 0}.b{font-weight:700;font-size:1.25em}img{max-width:28mm;max-height:22mm}small{font-size:.9em}button{margin:14px auto;display:block;padding:12px 24px;font-size:16px}@media print{button{display:none}}</style><body>
<div class="c"><?php if ($B['logo']) echo '<img src="' . h(img($B['logo'])) . '" alt="">'; ?><h1><?= h($B['name']) ?></h1><?= h($B['address']) ?><?= $B['phone'] ? '<br>Tel. ' . h($B['phone']) : '' ?><?= $B['nit'] ? '<br>NIT ' . h($B['nit']) : '' ?></div><hr>
<?php
echo $L($s['status'] === 'cobrada' ? 'Ticket #' . $s['number'] : ($s['status'] === 'anulada' ? 'ANULADO #' : 'Cuenta #') . $s['number'], dt($o['closed_at'] ?: date('Y-m-d H:i')));
if ($s['mesa']) echo $L('Mesa', $s['mesa']); if ($G) echo $L('Persona', $G['name']); echo $L('Cliente', $s['customer'] ?: 'Consumidor final'); if ($o['customer_id']) echo $L('NIT', val('SELECT nit FROM customers WHERE id=?', [$o['customer_id']]) ?: 'CF'); if ($o['un']) echo $L('Atendió', $o['un']);
echo '<hr>'; $m = []; foreach ($items as $i) { $k = $i['name'] . '|' . $i['price']; $m[$k] = $m[$k] ?? [0, $i['name'], $i['price'], 0]; $m[$k][0] += $i['qty']; $m[$k][3] += $i['total']; } foreach ($m as $i) echo $L(qty($i[0]) . ' ' . $i[1], money($i[3]));
echo '<hr>';
if ($G) { if ($G['shared'] > 0) echo $L('Parte de lo compartido', money($G['shared'])); if ($s['discount'] > 0) echo $L('Descuento incluido', ''); echo $L('Total', money($G['share']), 'b'); if ($G['paid'] > 0) echo $L('Pagado', money($G['paid'])) . $L('Pendiente', money($G['due']), 'b'); }
else { if ($s['discount'] > 0) echo $L('Subtotal', money($s['subtotal'])) . $L('Descuento', '-' . money($s['discount'])); echo $L('Total', money($s['total']), 'b'); $t = 0;
    foreach ($s['payments'] as $p) if ($p['status'] === 'confirmado') { $t += $p['tip']; echo $L(METHODS[$p['method']] . ($p['reference'] ? ' ' . $p['reference'] : ''), money($p['amount'])); } if ($t > 0) echo $L('Propina', money($t)); $r = row("SELECT received,amount,tip FROM payments WHERE order_id=? AND received IS NOT NULL AND status='confirmado' ORDER BY id DESC LIMIT 1", [$s['id']]); if ($r && count($s['payments']) === 1) echo $L('Recibido', money($r['received'])) . $L('Cambio', money($r['received'] - $r['amount'] - $r['tip']));
    if ($s['status'] === 'abierta' && $s['paid'] > 0) echo $L('Pendiente', money($s['left']), 'b');
    if ($s['status'] === 'abierta' && count($s['guests']) > 1) { echo '<hr>'; foreach ($s['guests'] as $x) echo $L($x['name'], $x['due'] > 0 ? money($x['due']) : 'Pagado'); }
    if ($s['status'] === 'abierta' && $B['tip_percent']) echo '<hr>' . $L('Propina sugerida ' . $B['tip_percent'] . '%', money($s['left'] * $B['tip_percent'] / 100)); }
?><hr><div class="c"><?= h($B['ticket_footer']) ?><br><small>Este documento no es una factura.</small></div><button onclick="print()">Imprimir</button><script>addEventListener('load',()=>setTimeout(()=>print(),250))</script></body></html>
