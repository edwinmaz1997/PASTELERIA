<?php
/* Entrega vouchers privados solo a quien pertenecen. */
require __DIR__ . '/app/boot.php';
$f = basename(g('f')); $u = user();
if (!$u || !preg_match('/^[0-9a-f]{32}\.(jpg|png|webp|pdf)$/', $f)) { http_response_code(404); exit('No encontrado'); }
$ok = false;
foreach (['membership_payments', 'payments', 'expenses', 'purchases'] as $t) { $b = val("SELECT business_id FROM $t WHERE voucher=?", [$f]); if ($b !== false) { $ok = $u['role'] === 'super' || ((int)$b === (int)$u['business_id'] && can(['payments' => 'cobrar', 'expenses' => 'gastos', 'purchases' => 'compras', 'membership_payments' => 'membresia'][$t])); break; } }
if (!$ok && ($e = row('SELECT e.business_id,e.order_id FROM event_images x JOIN events e ON e.id=x.event_id WHERE x.file=?', [$f]))) $ok = $u['role'] === 'super' || ((int)$e['business_id'] === (int)$u['business_id'] && (is_owner() || (can('cocina') && val("SELECT 1 FROM order_items WHERE order_id=? AND status IN ('pendiente','preparando','listo') LIMIT 1", [$e['order_id']])))); // cocina ve la foto solo mientras lo prepara
$path = ROOT . '/uploads/private/' . $f;
if (!$ok || !is_file($path)) { http_response_code(404); exit('No encontrado'); }
$m = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'pdf' => 'application/pdf'][pathinfo($f, PATHINFO_EXTENSION)];
header("Content-Type: $m"); header('Content-Length: ' . filesize($path)); header('Cache-Control: private, max-age=3600'); header('Content-Disposition: inline'); readfile($path);
