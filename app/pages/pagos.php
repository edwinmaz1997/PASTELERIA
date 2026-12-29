<?php
defined('APP') || exit;
require_once __DIR__ . '/negocios.php';
if ($post) {
    $id = (int)p('id');
    if (p('act') === 'aprobar') { $to = tx(function () use ($id) { return approve_membership($id); }); flash('Pago aprobado. Membresía pagada hasta el ' . d($to) . '.'); }
    if (p('act') === 'rechazar') { q("UPDATE membership_payments SET status='rechazado', notes=?, reviewed_at=NOW() WHERE id=? AND status='pendiente'", [cut(p('notes'), 255), $id]); flash('Pago rechazado.'); }
    go(url('pagos', ['st' => g('st')]));
}
page_top('Pagos de membresía', 'pagos'); $st = g('st'); echo '<div class="chips" style="margin-bottom:14px">';
foreach (['' => 'Todos', 'pendiente' => 'Por revisar', 'aprobado' => 'Aprobados', 'rechazado' => 'Rechazados'] as $k => $v) echo '<a class="chip' . ($k === $st ? ' on' : '') . '" href="' . url('pagos', ['st' => $k]) . '">' . $v . '</a>'; echo '</div>';
[$r, $pg] = paged('SELECT p.*, b.name FROM membership_payments p JOIN businesses b ON b.id=p.business_id' . ($st ? ' WHERE p.status=?' : '') . ' ORDER BY p.id DESC', $st ? [$st] : []);
if (!$r) echo blank('No hay pagos aquí', 'Los vouchers que suban los negocios aparecen en esta lista.');
else { echo '<div class="list">'; foreach ($r as $y) echo '<div class="lrow"><div class="m"><strong>' . h($y['name']) . '</strong><small>' . dt($y['created_at']) . ', ' . mb_strtolower(METHODS[$y['method']] ?? '') . ', período ' . mb_strtolower(CYCLES[$y['cycle']][0]) . ($y['reference'] ? ', ref. ' . h($y['reference']) : '') . ($y['notes'] ? '. ' . h($y['notes']) : '') . '</small></div><span class="amt">' . money($y['amount']) . '</span>' . pill($y['status'] === 'pendiente' ? 'Por revisar' : ucfirst($y['status']), ['aprobado' => 'good', 'pendiente' => 'warn', 'rechazado' => 'bad'][$y['status']]) . '<div class="do">' . voucher_link($y['voucher']) . ($y['status'] === 'pendiente' ? act_btn('aprobar', $y['id'], 'Aprobar', 'check', '¿Aprobar este pago y extender la membresía?') . '<button class="ib bad" data-open="rech" data-fill=\'' . js(['id' => $y['id']]) . '\' aria-label="Rechazar" title="Rechazar">' . icon('x') . '</button>' : '') . '</div></div>'; echo '</div>' . $pg; }
echo modal('rech', 'Rechazar pago', '<div class="wide">' . field('Motivo, lo verá el negocio', 'notes', '', 'required') . '</div>', 'rechazar', 'Rechazar'); page_end();
