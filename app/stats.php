<?php
defined('APP') || exit;
/* Resultado del período. Ganancia neta = ventas - costo de lo vendido - gastos. Las compras no se restan: entran como costo al vender. */
function profit($de, $al) {
    global $B; $r = [$B['id'], "$de 00:00:00", "$al 23:59:59"];
    $o = row("SELECT COUNT(*) n, COALESCE(SUM(total),0) ventas, COALESCE(SUM(discount),0) descuentos, COALESCE(SUM(charges),0) cargos, COALESCE(SUM(tip),0) propinas FROM orders WHERE business_id=? AND status='cobrada' AND closed_at BETWEEN ? AND ?", $r);
    $o['costo'] = val("SELECT COALESCE(SUM(i.qty*i.cost),0) FROM order_items i JOIN orders o ON o.id=i.order_id WHERE o.business_id=? AND o.status='cobrada' AND o.closed_at BETWEEN ? AND ? AND i.status<>'cancelado'", $r);
    $o['libres'] = val("SELECT COALESCE(SUM(i.qty*i.price),0) FROM order_items i JOIN orders o ON o.id=i.order_id WHERE o.business_id=? AND o.status='cobrada' AND o.closed_at BETWEEN ? AND ? AND i.status<>'cancelado' AND i.source='libre'", $r);
    $o['gastos'] = val('SELECT COALESCE(SUM(amount),0) FROM expenses WHERE business_id=? AND date BETWEEN ? AND ?', [$B['id'], $de, $al]);
    $o['compras'] = val("SELECT COALESCE(SUM(total),0) FROM purchases WHERE business_id=? AND status<>'anulada' AND date BETWEEN ? AND ?", [$B['id'], $de, $al]);
    $o = array_map('floatval', $o); $o['bruta'] = $o['ventas'] - $o['costo']; $o['neta'] = $o['bruta'] - $o['gastos']; $o['promedio'] = $o['n'] ? $o['ventas'] / $o['n'] : 0; return $o;
}
/* Ventas por día (o por mes si el rango es largo), con los días sin ventas en cero */
function sales_series($de, $al) {
    global $B; $m = (strtotime($al) - strtotime($de)) / 86400 > 62; $f = $m ? '%Y-%m' : '%Y-%m-%d'; $s = [];
    for ($t = strtotime($m ? substr($de, 0, 7) . '-01' : $de); $t <= strtotime($al); $t = strtotime($m ? '+1 month' : '+1 day', $t)) $s[date($m ? 'Y-m' : 'Y-m-d', $t)] = 0;
    foreach (rows("SELECT DATE_FORMAT(closed_at,'$f') k, SUM(total) v FROM orders WHERE business_id=? AND status='cobrada' AND closed_at BETWEEN ? AND ? GROUP BY k", [$B['id'], "$de 00:00:00", "$al 23:59:59"]) as $x) $s[$x['k']] = (float)$x['v'];
    return [$s, function ($k) use ($m) { return $m ? mes($k) : date('d/m', strtotime($k)); }];
}
function top_products($de, $al, $n = 0) { global $B; return rows("SELECT i.name, SUM(i.qty) q, SUM(i.qty*i.price) v, SUM(i.qty*i.cost) c FROM order_items i JOIN orders o ON o.id=i.order_id WHERE o.business_id=? AND o.status='cobrada' AND o.closed_at BETWEEN ? AND ? AND i.status<>'cancelado' GROUP BY i.product_id,i.name ORDER BY v DESC" . ($n ? " LIMIT $n" : ''), [$B['id'], "$de 00:00:00", "$al 23:59:59"]); }
