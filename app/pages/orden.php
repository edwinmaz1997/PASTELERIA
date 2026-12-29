<?php
defined('APP') || exit; require_once ROOT . '/app/orders.php';
$id = (int)g('id'); $o = $id ? order_state($id) : null; $type = $o ? $o['type'] : (g('tipo') === 'llevar' ? 'llevar' : 'mostrador');
page_top($o ? ($o['mesa'] ?: 'Pedido #' . $o['number']) : ($type === 'llevar' ? 'Para llevar' : 'Venta rápida'), $o && $o['mesa_id'] ? 'mesas' : 'orden', '<a class="btn" href="' . url($o && $o['status'] !== 'abierta' && can('ventas') ? 'ventas' : 'mesas') . '">' . icon('back') . '<span>Volver</span></a>');
$prods = rows('SELECT id,category_id cat,name,sku,price,track_stock ts,stock,image,available av FROM products WHERE business_id=? AND active=1 ORDER BY name', [$B['id']]);
foreach ($prods as &$x) $x['image'] = img($x['image']); unset($x);
$cats = rows('SELECT id,name,icon FROM categories WHERE business_id=? ORDER BY sort,name', [$B['id']]);
echo '<div class="pos"><section class="pos-l"><div class="bar"><label class="srch">' . icon('search') . '<input type="search" id="q" placeholder="Buscar producto o código" aria-label="Buscar producto" autocomplete="off"></label></div><div class="chips" id="cats"></div><div class="tiles" id="tiles"></div></section><aside class="cartp" id="cart" aria-label="Pedido"></aside></div><button class="btn pri big goc" id="goc"></button>';
$cust = rows('SELECT id,name,nit,phone FROM customers WHERE business_id=? AND active=1 ORDER BY name LIMIT 2000', [$B['id']]); $mesas = rows('SELECT m.id,m.name,a.name area FROM mesas m LEFT JOIN areas a ON a.id=m.area_id WHERE m.business_id=? AND m.active=1 ORDER BY a.sort,m.sort,m.id', [$B['id']]);
page_end(); echo '<script>const DATA=' . js(['order' => $o, 'type' => $type, 'prods' => $prods, 'cats' => $cats, 'cust' => $cust, 'mesas' => $mesas, 'tip' => (int)$B['tip_percent'], 'pay' => can('cobrar'), 'owner' => in_array(user()['role'], ['super', 'propietario'], true), 'methods' => METHODS, 'cash' => (bool)cash_session()]) . '</script><script src="' . asset('orden.js') . '"></script>';
