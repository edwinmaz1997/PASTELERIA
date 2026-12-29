<?php
defined('APP') || exit;
if ($post) {
    $f = upload('voucher', 'private', 1600); if (!$f && p('method') !== 'efectivo') fail('Adjunta la foto del voucher.');
    ins('membership_payments', ['business_id' => $B['id'], 'amount' => num(p('amount'), 0.01), 'method' => isset(METHODS[p('method')]) ? p('method') : 'otro', 'reference' => cut(p('reference'), 80), 'voucher' => $f, 'cycle' => $B['cycle'], 'user_id' => user()['id'], 'created_at' => date('Y-m-d H:i:s')]);
    flash('Voucher enviado. Te avisaremos aquí cuando se apruebe.'); go(url('membresia'));
}
page_top('Membresía', 'membresia', btn('Enviar voucher', 'clip', 'data-open="pago"', 'pri keep')); $x = days_left($B); $cur = pset('currency', 'Q');
if (!membership_ok($B)) echo '<div class="notice bad">' . ($B['status'] !== 'activo' ? 'Tu negocio está suspendido.' : 'Tu membresía venció y el sistema está en pausa.') . ' Tus datos siguen guardados. Envía el voucher de pago para reactivarlo.</div>';
echo '<div class="figs"><div class="fig main"><span>Pago ' . mb_strtolower(CYCLES[$B['cycle']][0]) . '</span><b>' . $cur . number_format($B['price'], 2) . '</b></div><div class="fig"><span>Vence</span><b>' . d($B['due_date']) . '</b><small>' . ($x < 0 ? 'Venció hace ' . -$x . ' días' : ($x ? "Faltan $x días" : 'Hoy')) . '</small></div></div><div class="cols"><section class="panel"><h2>Dónde pagar</h2><p>' . (nl2br(h(pset('bank'))) ?: 'Pide los datos de pago a soporte.') . '</p>' . (pset('phone') ? '<p style="margin-top:10px">Soporte: ' . h(pset('phone')) . '</p>' : '') . '</section><section class="panel"><h2>Tus pagos</h2>';
$r = rows('SELECT * FROM membership_payments WHERE business_id=? ORDER BY id DESC LIMIT 40', [$B['id']]); if (!$r) echo '<p class="mute">Aún no hay pagos.</p>';
foreach ($r as $y) echo '<div class="lrow"><div class="m"><strong>' . $cur . number_format($y['amount'], 2) . '</strong><small>' . dt($y['created_at']) . ($y['status'] === 'rechazado' && $y['notes'] ? '. ' . h($y['notes']) : '') . '</small></div>' . pill($y['status'] === 'pendiente' ? 'En revisión' : ucfirst($y['status']), ['aprobado' => 'good', 'pendiente' => 'warn', 'rechazado' => 'bad'][$y['status']]) . voucher_link($y['voucher']) . '</div>';
echo '</section></div>' . modal('pago', 'Enviar voucher de pago', field("Monto ($cur)", 'amount', $B['price'], 'type="number" step="0.01" min="0.01" required') . select_f('Forma de pago', 'method', METHODS, 'transferencia') . field('No. de voucher o boleta', 'reference') . file_f('Foto o PDF del voucher', 'voucher', VOUCHER_ACCEPT), 'enviar', 'Enviar voucher', true); page_end();
