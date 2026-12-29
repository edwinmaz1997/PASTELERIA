<?php
defined('APP') || exit; require_once ROOT . '/app/orders.php';
if ($post) {
    $id = (int)p('id'); $a = p('act');
    if ($a === 'guardar') {
        $lines = json_decode(p('lines'), true) ?: []; if (!$lines) fail('Agrega al menos un producto a la compra.'); $s = (int)p('supplier_id'); if ($s) own('suppliers', $s); $f = upload('voucher', 'private', 1600);
        tx(function () use ($lines, $s, $f, $B) {
            $c = ins('purchases', ['business_id' => $B['id'], 'supplier_id' => $s ?: null, 'date' => vdate(p('date')), 'doc' => cut(p('doc'), 60), 'method' => isset(METHODS[p('method')]) ? p('method') : 'otro', 'status' => p('status') === 'pendiente' ? 'pendiente' : 'pagada', 'voucher' => $f, 'notes' => cut(p('notes'), 255), 'user_id' => user()['id'], 'created_at' => date('Y-m-d H:i:s')]); $t = 0;
            foreach ($lines as $l) {
                $x = row('SELECT * FROM products WHERE id=? AND business_id=? FOR UPDATE', [(int)($l['id'] ?? 0), $B['id']]); if (!$x || $x['type'] !== 'estandar') fail('Un producto de la compra no es válido.');
                $q = round(num($l['qty'] ?? 0, .01), 2); $k = num($l['cost'] ?? 0); $t += (int)round($q * $k * 100);
                ins('purchase_items', ['purchase_id' => $c, 'product_id' => $x['id'], 'name' => $x['name'], 'qty' => $q, 'cost' => $k]);
                $st = max(0, (float)$x['stock']); $new = $x['track_stock'] && $st > 0 ? ($st * $x['cost'] + $q * $k) / ($st + $q) : $k; // costo promedio
                q('UPDATE products SET cost=? WHERE id=?', [round($new, 4), $x['id']]); stock_move($x['id'], $q, 'compra', 'Compra #' . $c);
            }
            q('UPDATE purchases SET total=? WHERE id=?', [dec($t), $c]);
        }); flash('Compra guardada. Existencias y costos actualizados.');
    }
    if ($a === 'pagar') { own('purchases', $id); q("UPDATE purchases SET status='pagada' WHERE id=? AND business_id=? AND status='pendiente'", [$id, $B['id']]); flash('Compra marcada como pagada.'); }
    if ($a === 'anular') tx(function () use ($id, $B) { $c = row('SELECT * FROM purchases WHERE id=? AND business_id=? FOR UPDATE', [$id, $B['id']]); if (!$c || $c['status'] === 'anulada') fail('Esa compra ya está anulada.'); foreach (rows('SELECT * FROM purchase_items WHERE purchase_id=?', [$id]) as $i) stock_move($i['product_id'], -$i['qty'], 'anulacion', 'Compra #' . $id, false); q("UPDATE purchases SET status='anulada' WHERE id=?", [$id]); flash('Compra anulada. Se descontó la existencia que había sumado.'); });
    go('index.php?' . http_build_query($_GET));
}
[$de, $al] = get_range(); $prods = rows("SELECT id,name,sku,cost,stock,track_stock FROM products WHERE business_id=? AND active=1 AND type='estandar' ORDER BY name", [$B['id']]);
page_top('Compras', 'compras', btn('Nueva compra', 'plus', 'data-open="compra"')); echo daterange($de, $al);
$t = row("SELECT COALESCE(SUM(IF(status<>'anulada' AND date BETWEEN ? AND ?,total,0)),0) t, COALESCE(SUM(IF(status='pendiente',total,0)),0) d FROM purchases WHERE business_id=?", [$de, $al, $B['id']]);
echo '<div class="figs"><div class="fig main"><span>Comprado en el período</span><b>' . money($t['t']) . '</b></div><div class="fig"><span>Por pagar a proveedores</span><b>' . money($t['d']) . '</b></div></div>';
[$r, $pg] = paged("SELECT c.*, s.name sup FROM purchases c LEFT JOIN suppliers s ON s.id=c.supplier_id WHERE c.business_id=? AND (c.date BETWEEN ? AND ? OR c.status='pendiente') ORDER BY c.date DESC,c.id DESC", [$B['id'], $de, $al]);
if (!$r) echo blank('No hay compras en estas fechas', 'Al registrar una compra se suma la existencia y se actualiza el costo de cada producto.', btn('Nueva compra', 'plus', 'data-open="compra"'));
else { $its = []; foreach (rows('SELECT * FROM purchase_items WHERE purchase_id IN (' . implode(',', array_map('intval', array_column($r, 'id'))) . ')') as $i) $its[$i['purchase_id']][] = qty($i['qty']) . ' ' . $i['name'];
    echo '<div class="list">'; foreach ($r as $c) echo '<div class="lrow' . ($c['status'] === 'anulada' ? ' off' : '') . '"><div class="m"><strong>' . h($c['sup'] ?: 'Sin proveedor') . '</strong><small>' . d($c['date']) . ($c['doc'] ? ', doc. ' . h($c['doc']) : '') . '. ' . h(implode(', ', $its[$c['id']] ?? [])) . '</small></div><span class="amt">' . money($c['total']) . '</span>' . pill(['pagada' => 'Pagada', 'pendiente' => 'Por pagar', 'anulada' => 'Anulada'][$c['status']], ['pagada' => 'good', 'pendiente' => 'warn', 'anulada' => ''][$c['status']]) . '<div class="do">' . voucher_link($c['voucher']) . ($c['status'] === 'pendiente' ? act_btn('pagar', $c['id'], 'Marcar pagada', 'check', '¿Marcar esta compra como pagada?') : '') . ($c['status'] !== 'anulada' ? act_btn('anular', $c['id'], 'Anular', 'trash', '¿Anular esta compra? Se descontará la existencia que sumó. El costo promedio no cambia.', 'bad') : '') . '</div></div>'; echo '</div>' . $pg; }
$so = ['' => 'Sin proveedor'] + array_column(rows('SELECT id,name FROM suppliers WHERE business_id=? AND active=1 ORDER BY name', [$B['id']]), 'name', 'id');
echo modal('compra', 'Nueva compra', select_f('Proveedor', 'supplier_id', $so) . field('Fecha', 'date', date('Y-m-d'), 'type="date" required') . '<div class="wide"><label class="f"><span>Agregar producto</span><input id="pq" list="pl" placeholder="Escribe el nombre y elígelo" autocomplete="off"></label><datalist id="pl"></datalist><div id="pls"></div><div class="tot main" style="margin-top:10px"><span>Total</span><span id="pt"></span></div></div><input type="hidden" name="lines" value="">' . field('No. de factura', 'doc') . select_f('Forma de pago', 'method', METHODS) . select_f('Estado', 'status', ['pagada' => 'Pagada', 'pendiente' => 'Por pagar (crédito)']) . file_f('Foto de factura o voucher', 'voucher', VOUCHER_ACCEPT) . '<div class="wide">' . field('Notas', 'notes') . '</div>', 'guardar', 'Guardar compra', true);
page_end(); echo '<script nonce="' . NONCE . '">const PR=' . js($prods) . ';' . <<<'J'
(()=>{const f=$('#compra form'),L=[],q=$('#pq');$('#pl').innerHTML=PR.map(p=>`<option value="${esc(p.name)}">`).join('');
const tot=()=>{f.lines.value=JSON.stringify(L.map(l=>({id:l.id,qty:l.qty,cost:l.cost})));$('#pt').textContent=fm(L.reduce((s,l)=>s+Math.round(l.qty*l.cost*100)/100,0))};
const draw=()=>{$('#pls').innerHTML=L.map((l,i)=>`<div class="it" style="align-items:center;flex-wrap:wrap"><div class="m" style="min-width:140px"><strong>${esc(l.name)}</strong></div><input type="number" step="0.01" min="0.01" value="${l.qty}" data-i="${i}" data-k="qty" aria-label="Cantidad" style="width:86px"><input type="number" step="0.01" min="0" value="${l.cost}" data-i="${i}" data-k="cost" aria-label="Costo por unidad" style="width:100px"><button type="button" class="ib bad" data-d="${i}" aria-label="Quitar">${ic('trash')}</button></div>`).join('')+(L.length?'<small>Cantidad y costo por unidad</small>':'');tot()};
const pick=e=>{if(e.type==='input'&&e.inputType&&e.inputType!=='insertReplacementText')return;const p=PR.find(x=>x.name===q.value||(x.sku&&x.sku===q.value));if(!p)return;const y=L.find(l=>l.id===p.id);y?y.qty=+y.qty+1:L.push({id:p.id,name:p.name,qty:1,cost:+Number(p.cost).toFixed(2)});q.value='';draw()};q.addEventListener('input',pick);q.addEventListener('change',pick);
q.addEventListener('keydown',e=>{if(e.key==='Enter'){e.preventDefault();pick(e)}});
$('#pls').addEventListener('input',e=>{const d=e.target.dataset;if(d.k){L[d.i][d.k]=e.target.value;tot()}});$('#pls').addEventListener('click',e=>{const b=e.target.closest('[data-d]');if(b){L.splice(b.dataset.d,1);draw()}});f.addEventListener('filled',()=>{L.length=0;draw()});draw()})()
J . '</script>';
