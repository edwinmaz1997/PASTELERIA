<?php
defined('APP') || exit;
$t = date('Y-m-d'); $soon = date('Y-m-d', strtotime('+7 days'));
$n = row("SELECT COUNT(*) total, SUM(status='activo' AND (due_date IS NULL OR due_date>=?)) act, SUM(status='activo' AND due_date<?) ven, SUM(status<>'activo') sus FROM businesses", [$t, $t]);
$mes = val("SELECT COALESCE(SUM(amount),0) FROM membership_payments WHERE status='aprobado' AND reviewed_at>=?", [date('Y-m-01')]);
$mrr = 0; $div = ['mensual' => 1, 'trimestral' => 3, 'semestral' => 6, 'anual' => 12]; foreach (rows("SELECT price,cycle FROM businesses WHERE status='activo'") as $r) $mrr += $r['price'] / $div[$r['cycle']];
$pend = (int)val("SELECT COUNT(*) FROM membership_payments WHERE status='pendiente'");
page_top('Resumen', 'admin', '<a class="btn pri" href="' . url('negocios', ['nuevo' => 1]) . '">' . icon('plus') . '<span>Nuevo negocio</span></a>');
if ($pend) echo '<div class="notice warn">' . ($pend === 1 ? 'Hay 1 pago por revisar.' : "Hay $pend pagos por revisar.") . ' <a href="' . url('pagos', ['st' => 'pendiente']) . '">Revisar</a></div>';
echo '<div class="figs"><div class="fig main"><span>Cobrado este mes</span><b>' . money($mes) . '</b></div><div class="fig"><span>Ingreso mensual esperado</span><b>' . money($mrr) . '</b></div><div class="fig"><span>Negocios al día</span><b>' . (int)$n['act'] . '</b></div><div class="fig"><span>Vencidos</span><b>' . (int)$n['ven'] . '</b></div><div class="fig"><span>Suspendidos</span><b>' . (int)$n['sus'] . '</b></div></div><div class="cols"><section class="panel"><h2>Por vencer o vencidos</h2>';
$r = rows("SELECT * FROM businesses WHERE status='activo' AND due_date<=? ORDER BY due_date LIMIT 20", [$soon]);
if (!$r) echo '<p class="mute">Nadie vence en los próximos 7 días.</p>';
foreach ($r as $b) { $x = days_left($b); echo '<a class="lrow" href="' . url('negocios', ['id' => $b['id']]) . '"><div class="m"><strong>' . h($b['name']) . '</strong><small>' . money($b['price']) . ' ' . mb_strtolower(CYCLES[$b['cycle']][0]) . '</small></div>' . ($x < 0 ? pill('Venció ' . d($b['due_date']), 'bad') : pill($x ? "En $x días" : 'Hoy', 'warn')) . '</a>'; }
echo '</section><section class="panel"><h2>Cobros por mes</h2>';
$m = []; for ($i = 11; $i >= 0; $i--) $m[date('Y-m', strtotime(date('Y-m-01') . " -$i months"))] = 0;
foreach (rows("SELECT DATE_FORMAT(reviewed_at,'%Y-%m') k, SUM(amount) v FROM membership_payments WHERE status='aprobado' AND reviewed_at>=? GROUP BY k", [array_keys($m)[0] . '-01']) as $x) $m[$x['k']] = (float)$x['v'];
require_once ROOT . '/app/charts.php'; echo vbars($m, function ($k) { return mes($k); });
echo '</section></div>'; page_end();
