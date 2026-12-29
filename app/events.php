<?php
defined('APP') || exit; require_once __DIR__ . '/orders.php';
/* Eventos programados. Cada evento tiene su pedido (orders.type='evento'), así los cobros, la caja y los reportes son los mismos de una venta.
   Empieza pendiente (cotización) y pasa a programado al confirmarla. Sus productos descuentan existencia al entregarse y nunca pasan por la pantalla de Cocina. La venta se cierra cuando está entregado y pagado. */
const EV_MODES = ['recoger' => 'El cliente lo recoge', 'domicilio' => 'Entrega a domicilio', 'lugar' => 'Se atiende en el lugar', 'local' => 'Es en el negocio'];

/* Lo mismo, dicho al cliente */
const EV_MODES_C = ['recoger' => 'Se recoge en el negocio', 'domicilio' => 'Entrega a domicilio', 'lugar' => 'Se atiende en el lugar', 'local' => 'Es en el negocio'];

function event_day($d, $year = false) { $D = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado']; $M = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre']; $t = strtotime($d); return $D[date('w', $t)] . ' ' . date('j', $t) . ' de ' . $M[date('n', $t) - 1] . ($year || date('Y', $t) !== date('Y') ? ' de ' . date('Y', $t) : ''); }
function event_when($e) { return event_day($e['date']) . ($e['time'] ? ', ' . substr($e['time'], 0, 5) : ''); }
function event_days($d) { return (int)round((strtotime($d) - strtotime(date('Y-m-d'))) / 86400); }
function event_in($d) { $n = event_days($d); return $n === 0 ? 'Hoy' : ($n === 1 ? 'Mañana' : ($n === -1 ? 'Ayer' : ($n > 0 ? "En $n días" : 'Hace ' . -$n . ' días'))); }

/* Fechas de pago con lo que falta de cada una. Lo que no tiene fecha se debe el día del evento. Montos en centavos. */
function event_plan($e, $total, $paid) {
    $r = []; $sum = 0;
    foreach (rows('SELECT id,date,amount FROM event_dues WHERE event_id=? ORDER BY date,id', [$e['id']]) as $x) { $a = min(cents($x['amount']), $total - $sum); if ($a < 0) $a = 0; $r[] = ['id' => (int)$x['id'], 'date' => $x['date'], 'amount' => $a, 'rest' => 0]; $sum += $a; }
    if ($total > $sum) $r[] = ['id' => 0, 'date' => $e['date'], 'amount' => $total - $sum, 'rest' => 1];
    usort($r, function ($a, $b) { return strcmp($a['date'], $b['date']) ?: $a['rest'] - $b['rest']; });
    $left = $paid; foreach ($r as &$x) { $u = min($left, $x['amount']); $left -= $u; $x['due'] = $x['amount'] - $u; } unset($x);
    return $r;
}
function event_late($plan) { $s = 0; foreach ($plan as $x) if ($x['date'] < date('Y-m-d')) $s += $x['due']; return $s; }
/* Lo que corresponde cobrar ahora: lo vencido y lo de hoy, o la siguiente fecha */
function event_next_due($plan) { $s = 0; foreach ($plan as $x) if ($x['date'] <= date('Y-m-d')) $s += $x['due']; if ($s) return $s; foreach ($plan as $x) if ($x['due']) return $x['due']; return 0; }
/* Enlace para el cliente. El nombre es solo para que se lea bonito; lo que vale es la clave del final. */
function event_link($e) { return base_url() . (pset('enlace_corto') ? 'cotizacion/' : 'cotizacion.php?c=') . ltrim(slug($e['title']) . '-', '-') . $e['code']; }
function event_images($id) { return rows('SELECT id,file FROM event_images WHERE event_id=? ORDER BY id', [(int)$id]); }
function event_of($oid) { return row('SELECT * FROM events WHERE order_id=?', [(int)$oid]); }

/* Productos cuya existencia no alcanza para lo que falta descontar */
function event_short($oid) {
    return rows("SELECT p.name, p.stock, SUM(i.qty*i.units) need FROM order_items i JOIN products p ON p.id=i.product_id WHERE i.order_id=? AND i.status='programado' AND i.stocked=0 AND p.track_stock=1 AND p.type='estandar' GROUP BY p.id,p.name,p.stock HAVING need>p.stock", [$oid]);
}
function event_item_out($o, $i) { return $i['product_id'] && !$i['stocked'] && stock_move($i['product_id'], -round($i['qty'] * $i['units'], 2), 'venta', 'Evento #' . $o['number']) ? 1 : (int)$i['stocked']; }
function event_deliver($e, $o) {
    if ($e['status'] === 'pendiente') fail('Confirma el evento antes de entregarlo.'); if ($e['status'] !== 'programado') fail('Este evento ya no está programado.');
    if (!val("SELECT 1 FROM order_items WHERE order_id=? AND status<>'cancelado' LIMIT 1", [$o['id']])) fail('Agrega los productos del evento antes de marcarlo como entregado.');
    foreach (rows("SELECT * FROM order_items WHERE order_id=? AND status='programado' ORDER BY id", [$o['id']]) as $i) q("UPDATE order_items SET status='entregado', stocked=? WHERE id=?", [event_item_out($o, $i), $i['id']]);
    q("UPDATE events SET status='entregado', delivered_at=NOW() WHERE id=?", [$e['id']]); alerts_done("kind='evento' AND order_id=?", [$o['id']]);
    return close_if_paid($o, recalc($o['id']) === 0);
}
/* Quita un pago. Si ya salió en un corte de caja cerrado, se registra una devolución hoy para no alterar ese corte. */
function event_refund($x) {
    if ($x['status'] !== 'confirmado' || $x['amount'] <= 0) return; $ref = 'Devolución del pago ' . $x['id'];
    if (val('SELECT 1 FROM payments WHERE order_id=? AND reference=?', [$x['order_id'], $ref])) return;
    if (!$x['cash_session_id'] || !val('SELECT closed_at FROM cash_sessions WHERE id=?', [$x['cash_session_id']])) { q("UPDATE payments SET status='anulado' WHERE id=?", [$x['id']]); return; }
    ins('payments', ['business_id' => $x['business_id'], 'order_id' => $x['order_id'], 'guest_id' => null, 'cash_session_id' => cash_session()['id'] ?? null, 'amount' => -$x['amount'], 'tip' => -$x['tip'], 'method' => $x['method'], 'reference' => $ref, 'status' => 'confirmado', 'user_id' => user()['id'] ?? null, 'created_at' => date('Y-m-d H:i:s')]);
}
/* Cancela el evento. $keep: el negocio se queda con lo pagado y cuenta como venta de hoy. */
function event_cancel($e, $o, $keep, $reason) {
    if (in_array($e['status'], ['cancelado', 'rechazado'], true)) fail('Este evento ya está cancelado.'); $quote = $e['status'] === 'pendiente';
    $paid = paid_cents($o['id']); $keep = $keep && $paid > 0 && $o['status'] === 'abierta' && $e['status'] === 'programado';
    foreach (rows("SELECT * FROM order_items WHERE order_id=? AND status<>'cancelado'", [$o['id']]) as $i) {
        if ($i['stocked']) stock_move($i['product_id'], round($i['qty'] * $i['units'], 2), 'devolucion', 'Evento cancelado #' . $o['number'], false);
        q("UPDATE order_items SET stocked=0, status='cancelado', notes=IF(notes='','Evento cancelado',notes) WHERE id=?", [$i['id']]);
    }
    if ($keep) {
        q('DELETE FROM order_charges WHERE order_id=?', [$o['id']]); ins('order_charges', ['order_id' => $o['id'], 'name' => 'Anticipo no devuelto', 'amount' => dec($paid), 'user_id' => user()['id'], 'created_at' => date('Y-m-d H:i:s')]);
        q("UPDATE orders SET status='cobrada', subtotal=0, discount=0, charges=?, total=?, tip=(SELECT COALESCE(SUM(tip),0) FROM payments WHERE order_id=? AND status='confirmado'), void_reason=?, closed_at=NOW() WHERE id=?", [dec($paid), dec($paid), $o['id'], cut($reason, 255), $o['id']]);
    } else {
        foreach (rows("SELECT * FROM payments WHERE order_id=? AND status='confirmado' AND amount>0", [$o['id']]) as $x) event_refund($x);
        q('UPDATE orders SET status=?, void_reason=?, closed_at=NOW() WHERE id=?', [$quote ? 'descartada' : 'anulada', cut($reason, 255), $o['id']]);
    }
    q('UPDATE events SET status=? WHERE id=?', [$quote ? 'rechazado' : 'cancelado', $e['id']]); close_calls($o); return [$keep, $paid];
}

/* ---------- Mensajes con el cliente ---------- */
function event_chat_open($e) { return in_array($e['status'], ['pendiente', 'programado'], true); }
/* Mensajes del evento. Quien los lee marca como vistos los de la otra parte. */
function event_msgs($e, $reader) {
    q('UPDATE event_msgs SET seen=1 WHERE event_id=? AND who<>? AND seen=0', [$e['id'], $reader]); if ($reader === 'negocio') alerts_done("kind='evento' AND order_id=? AND title LIKE '%escribió sobre%'", [$e['order_id']]);
    return array_map(function ($m) use ($reader) { return ['id' => (int)$m['id'], 'me' => $m['who'] === $reader, 'body' => $m['body'], 'at' => substr($m['created_at'], 0, 10) === date('Y-m-d') ? date('H:i', strtotime($m['created_at'])) : dt($m['created_at']), 'seen' => (int)$m['seen']]; }, rows('SELECT * FROM event_msgs WHERE event_id=? ORDER BY id', [$e['id']]));
}
function event_say($e, $who, $body) {
    if (!event_chat_open($e)) fail('Este evento ya no recibe mensajes.'); $body = trim(preg_replace("/\n{3,}/", "\n\n", str_replace("\r", '', (string)$body))); if ($body === '') fail('Escribe tu mensaje.'); if (mb_strlen($body) > 1000) fail('El mensaje es muy largo. Usa menos de 1000 letras.');
    if ((int)val('SELECT COUNT(*) FROM event_msgs WHERE event_id=?', [$e['id']]) >= 300) fail('Esta conversación ya tiene demasiados mensajes. Continúen por teléfono.');
    ins('event_msgs', ['business_id' => $e['business_id'], 'event_id' => $e['id'], 'who' => $who, 'body' => $body, 'user_id' => $who === 'negocio' ? user()['id'] : null, 'created_at' => date('Y-m-d H:i:s')]);
}
/* Panel del chat; assets/chat.js lo llena */
function event_chat_box($url, $open, $ph) { return '<div class="chat" data-chat="' . h($url) . '"><div class="chl" role="log" aria-live="polite" tabindex="0" aria-label="Mensajes"></div>' . ($open ? '<form class="chf"><textarea rows="2" maxlength="1000" placeholder="' . h($ph) . '" aria-label="Mensaje" required></textarea><button class="btn pri">Enviar</button></form>' : '') . '</div>'; }

/* ---------- Recordatorios ---------- */
/* Marca el recordatorio como enviado; false si ya lo estaba (aunque dos personas consulten a la vez) */
function event_once($e, $key) { return q('UPDATE events SET notified=CONCAT(notified,?) WHERE id=? AND FIND_IN_SET(?,notified)=0', [$key . ',', $e['id'], $key])->rowCount() === 1; }
/* Recordatorios que tocan hoy: [clave, título, texto] */
function event_due_notes($e) {
    $t = date('Y-m-d'); $n = event_days($e['date']); $R = []; $plan = event_plan($e, cents($e['total']), cents($e['paid'])); $left = max(0, cents($e['total']) - cents($e['paid'])); $who = $e['customer'] ? $e['customer'] . '. ' : ''; $m = function ($c) { return money($c / 100); };
    if ($e['status'] === 'pendiente') {
        if ($e['valid_until'] === $t) $R[] = ['v' . $e['valid_until'], 'Hoy vence la cotización: ' . $e['title'], $who . ($e['accepted_at'] ? 'Ya la aceptó. Confírmala.' : 'Todavía no la acepta.')];
        if ($n > 0 && $n <= max(1, (int)$e['remind_days'])) $R[] = ['c' . $e['date'], 'Sin confirmar: ' . $e['title'], 'Es para el ' . event_when($e) . '. Confírmalo o márcalo como no aceptado.'];
    } elseif ($e['status'] === 'programado') {
        if ($n > 0 && $n <= (int)$e['remind_days']) $R[] = ['a' . $e['date'], event_in($e['date']) . ': ' . $e['title'], ucfirst(event_when($e)) . '. ' . ($left ? 'Falta cobrar ' . $m($left) . '.' : 'Pagado completo.')];
        if ($n === 0) $R[] = ['h' . $e['date'], 'Hoy: ' . $e['title'], ($e['time'] ? 'A las ' . substr($e['time'], 0, 5) . '. ' : '') . ($left ? 'Falta cobrar ' . $m($left) . '.' : 'Pagado completo.')];
        if ($n < 0) $R[] = ['x' . $e['date'], $e['title'] . ': sin marcar como entregado', 'Era para el ' . event_when($e) . '. Márcalo como entregado o cambia la fecha.'];
        foreach ($plan as $x) if ($x['due'] && !$x['rest']) { $k = event_days($x['date']); $id = $x['id'] . '_' . $x['date'];
            if ($k === 1) $R[] = ["p1_$id", 'Mañana toca cobrar ' . $m($x['due']), $who . $e['title']]; elseif ($k === 0) $R[] = ["p2_$id", 'Hoy toca cobrar ' . $m($x['due']), $who . $e['title']]; elseif ($k < 0) $R[] = ["p3_$id", 'Pago atrasado de ' . $m($x['due']), $who . $e['title'] . '. Era para el ' . event_day($x['date']) . '.']; }
    } elseif ($e['status'] === 'entregado' && $left && $e['delivered_at'] && ($k = -event_days(substr($e['delivered_at'], 0, 10))) > 0) $R[] = ['s' . (int)floor(($k - 1) / 7), 'Entregado con saldo de ' . $m($left), $who . $e['title']];
    return $R;
}
function event_rows($w) { return "SELECT e.*, o.number, o.total, o.status ostatus, o.subtotal, c.name customer, c.phone cphone, (SELECT COALESCE(SUM(p.amount),0) FROM payments p WHERE p.order_id=o.id AND p.status='confirmado') paid, (SELECT COUNT(*) FROM event_msgs m WHERE m.event_id=e.id AND m.who='cliente' AND m.seen=0) unread FROM events e JOIN orders o ON o.id=e.order_id LEFT JOIN customers c ON c.id=o.customer_id WHERE $w"; }
/* Lo llama cualquier pantalla abierta del negocio y cron.php. Revisa cada 5 minutos, de 7 de la mañana a 9 de la noche. */
function events_remind($biz) {
    global $B; $h = (int)date('G'); if ($h < 7 || $h >= 21) return; $k = 'evrem_' . (int)$biz['id']; if (time() - (int)pset($k, 0) < 300) return; pset_save($k, time());
    $old = $B; $B = $biz;
    foreach (rows(event_rows("e.business_id=? AND o.status='abierta' AND e.date<=?") . ' ORDER BY e.date', [$biz['id'], date('Y-m-d', strtotime('+400 days'))]) as $e) foreach (event_due_notes($e) as $r) if (event_once($e, $r[0])) notify('evento', $r[1], $r[2], $e['order_id']);
    $B = $old;
}
/* Al crear o mover un evento no se avisa de lo que se acaba de escribir */
function event_hush($id) { $e = row(event_rows('e.id=?'), [$id]); foreach (event_due_notes($e) as $r) if (in_array($r[0][0], ['a', 'h', 'c', 'v'], true)) event_once($e, $r[0]); }
