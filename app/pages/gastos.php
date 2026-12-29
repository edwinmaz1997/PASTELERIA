<?php
defined('APP') || exit; require_once ROOT . '/app/orders.php';
$owner = in_array(user()['role'], ['super', 'propietario'], true);
if ($post) {
    $id = (int)p('id');
    if (p('act') === 'guardar') {
        $f = upload('voucher', 'private', 1600); $m = isset(METHODS[p('method')]) ? p('method') : 'otro'; $cs = p('from_cash') && $m === 'efectivo' ? cash_session() : null; if (p('from_cash') && $m === 'efectivo' && !$cs) fail('No hay una caja abierta. Ábrela o quita la opción de caja.');
        $d = ['category' => cut(p('category'), 60) ?: 'Otros', 'description' => cut(p('description'), 255), 'amount' => num(p('amount'), .01), 'date' => vdate(p('date')), 'method' => $m];
        ins('expenses', $d + ['voucher' => $f, 'cash_session_id' => $cs['id'] ?? null, 'business_id' => $B['id'], 'user_id' => user()['id'], 'created_at' => date('Y-m-d H:i:s')]); flash('Gasto guardado.');
    }
    if (p('act') === 'borrar') { if (!$owner) fail('Solo el propietario puede eliminar gastos.'); $e = own('expenses', $id); if ($e['cash_session_id'] && val('SELECT closed_at FROM cash_sessions WHERE id=?', [$e['cash_session_id']])) fail('Este gasto pertenece a una caja ya cerrada.'); q('DELETE FROM expenses WHERE id=? AND business_id=?', [$id, $B['id']]); drop_file($e['voucher'], 'private'); flash('Gasto eliminado.'); }
    go('index.php?' . http_build_query($_GET));
}
[$de, $al] = get_range(); page_top('Gastos', 'gastos', btn('Nuevo gasto', 'plus', 'data-open="gasto"')); echo daterange($de, $al);
$cat = rows('SELECT category, SUM(amount) t FROM expenses WHERE business_id=? AND date BETWEEN ? AND ? GROUP BY category ORDER BY t DESC', [$B['id'], $de, $al]);
echo '<div class="figs"><div class="fig main"><span>Gastos del período</span><b>' . money(array_sum(array_column($cat, 't'))) . '</b></div>'; foreach (array_slice($cat, 0, 3) as $c) echo '<div class="fig"><span>' . h($c['category']) . '</span><b>' . money($c['t']) . '</b></div>'; echo '</div>';
[$r, $pg] = paged('SELECT e.*, u.name un FROM expenses e LEFT JOIN users u ON u.id=e.user_id WHERE e.business_id=? AND e.date BETWEEN ? AND ? ORDER BY e.date DESC,e.id DESC', [$B['id'], $de, $al]);
if (!$r) echo blank('No hay gastos en estas fechas', 'Registra alquiler, luz, sueldos e insumos para ver tu ganancia real.', btn('Nuevo gasto', 'plus', 'data-open="gasto"'));
else { echo '<div class="list">'; foreach ($r as $e) echo '<div class="lrow"><div class="m"><strong>' . h($e['category']) . '</strong><small>' . d($e['date']) . ($e['description'] ? ', ' . h($e['description']) : '') . ($e['cash_session_id'] ? ', salió de caja' : '') . '</small></div><span class="amt">' . money($e['amount']) . '</span>' . pill(METHODS[$e['method']] ?? 'Otro') . '<div class="do">' . voucher_link($e['voucher']) . ($owner ? act_btn('borrar', $e['id'], 'Eliminar', 'trash', '¿Eliminar este gasto?', 'bad') : '') . '</div></div>'; echo '</div>' . $pg; }
$cs = array_unique(array_merge(array_column($cat, 'category'), ['Alquiler', 'Luz', 'Agua', 'Internet', 'Sueldos', 'Insumos', 'Mantenimiento', 'Publicidad', 'Transporte'])); $dl = ''; foreach ($cs as $c) $dl .= '<option value="' . h($c) . '">';
echo modal('gasto', 'Nuevo gasto', field('Categoría', 'category', '', 'list="gc" required') . "<datalist id=\"gc\">$dl</datalist>" . field('Monto', 'amount', '', 'type="number" step="0.01" min="0.01" required') . field('Fecha', 'date', date('Y-m-d'), 'type="date" required') . select_f('Forma de pago', 'method', METHODS) . '<div class="wide">' . field('Descripción', 'description') . '</div><div class="wide">' . file_f('Factura o voucher', 'voucher', VOUCHER_ACCEPT) . '</div>' . check_f('Salió del efectivo de la caja', 'from_cash', false, 'Se descuenta del corte de caja abierto'), 'guardar', 'Guardar gasto', true); page_end();
