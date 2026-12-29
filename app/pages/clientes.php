<?php
defined('APP') || exit; require ROOT . '/app/contacts.php';
contacts_page('customers', 'clientes', ['titulo' => 'Clientes', 'uno' => 'Cliente', 'nuevo' => 'Nuevo cliente', 'vacio' => 'Aún no hay clientes', 'ayuda' => 'Guárdalos para ponerlos en el ticket y ver quién te compra más.', 'cuenta' => function ($n) { return $n === 1 ? '1 compra' : "$n compras"; },
    'sql' => "SELECT x.*, (SELECT COUNT(*) FROM orders o WHERE o.customer_id=x.id AND o.status='cobrada') n, (SELECT COALESCE(SUM(o.total),0) FROM orders o WHERE o.customer_id=x.id AND o.status='cobrada') t FROM customers x"]);
