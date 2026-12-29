<?php
defined('APP') || exit; require ROOT . '/app/contacts.php';
contacts_page('suppliers', 'proveedores', ['titulo' => 'Proveedores', 'uno' => 'Proveedor', 'nuevo' => 'Nuevo proveedor', 'vacio' => 'Aún no hay proveedores', 'ayuda' => 'Agrégalos para registrar a quién le compras y cuánto le debes.', 'cuenta' => function ($n) { return $n === 1 ? '1 compra' : "$n compras"; },
    'sql' => "SELECT x.*, (SELECT COUNT(*) FROM purchases o WHERE o.supplier_id=x.id AND o.status<>'anulada') n, (SELECT COALESCE(SUM(o.total),0) FROM purchases o WHERE o.supplier_id=x.id AND o.status<>'anulada') t FROM suppliers x"]);
