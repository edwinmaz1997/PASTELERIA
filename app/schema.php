<?php
defined('APP') || exit;
const SCHEMA_VERSION = 14;
/* Roles con que empieza cada negocio; el propietario puede cambiarlos o borrarlos */
const DEFAULT_ROLES = ['Mesero' => 'pedidos,cocina', 'Cajero' => 'pedidos,cobrar,ventas,caja,gastos,clientes,cocina', 'Mesero y cajero' => 'pedidos,cobrar,ventas,caja', 'Cocina' => 'cocina'];

/* Crea o actualiza las tablas. Al cambiar el esquema: subir SCHEMA_VERSION y agregar el ALTER en $steps. */
function migrate() {
    $o = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
    $id = 'id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY'; $b = 'business_id INT UNSIGNED NOT NULL'; $m = 'DECIMAL(12,2) NOT NULL DEFAULT 0';
    $T = [
    'settings' => 'k VARCHAR(60) PRIMARY KEY, v TEXT',
    'login_attempts' => "$id, ip VARCHAR(45) NOT NULL, email VARCHAR(150) NOT NULL, created_at DATETIME NOT NULL, KEY (ip,created_at), KEY (email,created_at)",
    'businesses' => "$id, name VARCHAR(120) NOT NULL, kind VARCHAR(60) NOT NULL DEFAULT '', nit VARCHAR(30) NOT NULL DEFAULT '', phone VARCHAR(40) NOT NULL DEFAULT '', email VARCHAR(150) NOT NULL DEFAULT '', address VARCHAR(255) NOT NULL DEFAULT '',
        logo VARCHAR(60) NULL, cover VARCHAR(60) NULL, color VARCHAR(7) NOT NULL DEFAULT '#b3123f', color2 VARCHAR(7) NOT NULL DEFAULT '#1f3d4d', currency VARCHAR(5) NOT NULL DEFAULT 'Q',
        ticket_width TINYINT NOT NULL DEFAULT 80, ticket_footer VARCHAR(255) NOT NULL DEFAULT '¡Gracias por su compra!', tip_percent TINYINT NOT NULL DEFAULT 10, welcome VARCHAR(255) NOT NULL DEFAULT '', bank_info TEXT NULL,
        qr_orders TINYINT NOT NULL DEFAULT 1, qr_auto TINYINT NOT NULL DEFAULT 0, qr_voucher TINYINT NOT NULL DEFAULT 1,
        price $m, cycle VARCHAR(12) NOT NULL DEFAULT 'mensual', due_date DATE NULL, status VARCHAR(12) NOT NULL DEFAULT 'activo', notes TEXT NULL, order_seq INT UNSIGNED NOT NULL DEFAULT 0, created_at DATETIME NOT NULL",
    'users' => "$id, business_id INT UNSIGNED NULL, name VARCHAR(100) NOT NULL, email VARCHAR(150) NOT NULL UNIQUE, password VARCHAR(255) NOT NULL, role VARCHAR(15) NOT NULL, role_id INT UNSIGNED NULL, nav VARCHAR(255) NOT NULL DEFAULT '', active TINYINT NOT NULL DEFAULT 1, last_login DATETIME NULL, created_at DATETIME NOT NULL, KEY (business_id)",
    'roles' => "$id, $b, name VARCHAR(60) NOT NULL, perms VARCHAR(255) NOT NULL DEFAULT '', KEY (business_id)",
    'membership_payments' => "$id, $b, amount $m, method VARCHAR(15) NOT NULL, reference VARCHAR(80) NOT NULL DEFAULT '', voucher VARCHAR(60) NULL, cycle VARCHAR(12) NOT NULL, period_from DATE NULL, period_to DATE NULL, status VARCHAR(12) NOT NULL DEFAULT 'pendiente', notes VARCHAR(255) NOT NULL DEFAULT '', user_id INT UNSIGNED NULL, created_at DATETIME NOT NULL, reviewed_at DATETIME NULL, KEY (business_id), KEY (status)",
    'areas' => "$id, $b, name VARCHAR(60) NOT NULL, sort INT NOT NULL DEFAULT 0, KEY (business_id)",
    'mesas' => "$id, $b, area_id INT UNSIGNED NULL, name VARCHAR(40) NOT NULL, capacity TINYINT UNSIGNED NOT NULL DEFAULT 4, shape VARCHAR(10) NOT NULL DEFAULT 'cuadrada', token CHAR(32) NOT NULL UNIQUE, active TINYINT NOT NULL DEFAULT 1, sort INT NOT NULL DEFAULT 0, KEY (business_id)",
    'categories' => "$id, $b, name VARCHAR(60) NOT NULL, icon VARCHAR(16) NOT NULL DEFAULT '', sort INT NOT NULL DEFAULT 0, KEY (business_id)",
    'products' => "$id, $b, category_id INT UNSIGNED NULL, supplier_id INT UNSIGNED NULL, type VARCHAR(10) NOT NULL DEFAULT 'estandar', name VARCHAR(120) NOT NULL, description VARCHAR(500) NOT NULL DEFAULT '', sku VARCHAR(50) NOT NULL DEFAULT '', price $m, cost DECIMAL(12,4) NOT NULL DEFAULT 0, track_stock TINYINT NOT NULL DEFAULT 0, stock $m, min_stock $m, image VARCHAR(60) NULL, in_menu TINYINT NOT NULL DEFAULT 1, kitchen TINYINT NOT NULL DEFAULT 0, available TINYINT NOT NULL DEFAULT 1, active TINYINT NOT NULL DEFAULT 1, created_at DATETIME NOT NULL, KEY (business_id,active)",
    'product_variants' => "$id, $b, product_id INT UNSIGNED NOT NULL, name VARCHAR(60) NOT NULL, price $m, cost DECIMAL(12,4) NULL, units DECIMAL(12,2) NOT NULL DEFAULT 1, sort INT NOT NULL DEFAULT 0, active TINYINT NOT NULL DEFAULT 1, KEY (business_id,active), KEY (product_id)",
    'stock_moves' => "$id, $b, product_id INT UNSIGNED NOT NULL, qty $m, stock_after $m, reason VARCHAR(15) NOT NULL, ref VARCHAR(80) NOT NULL DEFAULT '', user_id INT UNSIGNED NULL, created_at DATETIME NOT NULL, KEY (business_id,product_id)",
    'customers' => "$id, $b, name VARCHAR(120) NOT NULL, nit VARCHAR(30) NOT NULL DEFAULT '', phone VARCHAR(40) NOT NULL DEFAULT '', email VARCHAR(150) NOT NULL DEFAULT '', address VARCHAR(255) NOT NULL DEFAULT '', notes VARCHAR(255) NOT NULL DEFAULT '', active TINYINT NOT NULL DEFAULT 1, created_at DATETIME NOT NULL, KEY (business_id)",
    'suppliers' => "$id, $b, name VARCHAR(120) NOT NULL, nit VARCHAR(30) NOT NULL DEFAULT '', phone VARCHAR(40) NOT NULL DEFAULT '', email VARCHAR(150) NOT NULL DEFAULT '', address VARCHAR(255) NOT NULL DEFAULT '', notes VARCHAR(255) NOT NULL DEFAULT '', active TINYINT NOT NULL DEFAULT 1, created_at DATETIME NOT NULL, KEY (business_id)",
    'purchases' => "$id, $b, supplier_id INT UNSIGNED NULL, date DATE NOT NULL, doc VARCHAR(60) NOT NULL DEFAULT '', method VARCHAR(15) NOT NULL DEFAULT 'efectivo', total $m, status VARCHAR(12) NOT NULL DEFAULT 'pagada', voucher VARCHAR(60) NULL, notes VARCHAR(255) NOT NULL DEFAULT '', user_id INT UNSIGNED NULL, created_at DATETIME NOT NULL, KEY (business_id,date)",
    'purchase_items' => "$id, purchase_id INT UNSIGNED NOT NULL, product_id INT UNSIGNED NOT NULL, name VARCHAR(120) NOT NULL, qty $m, cost DECIMAL(12,4) NOT NULL DEFAULT 0, KEY (purchase_id)",
    'expenses' => "$id, $b, category VARCHAR(60) NOT NULL, description VARCHAR(255) NOT NULL DEFAULT '', amount $m, date DATE NOT NULL, method VARCHAR(15) NOT NULL DEFAULT 'efectivo', voucher VARCHAR(60) NULL, cash_session_id INT UNSIGNED NULL, user_id INT UNSIGNED NULL, created_at DATETIME NOT NULL, KEY (business_id,date), KEY (cash_session_id)",
    'cash_sessions' => "$id, $b, user_id INT UNSIGNED NOT NULL, opening $m, opened_at DATETIME NOT NULL, closed_at DATETIME NULL, closed_by INT UNSIGNED NULL, expected DECIMAL(12,2) NULL, counted DECIMAL(12,2) NULL, notes VARCHAR(255) NOT NULL DEFAULT '', KEY (business_id,closed_at)",
    'orders' => "$id, $b, number INT UNSIGNED NOT NULL, type VARCHAR(10) NOT NULL DEFAULT 'mesa', mesa_id INT UNSIGNED NULL, label VARCHAR(80) NOT NULL DEFAULT '', customer_id INT UNSIGNED NULL, split TINYINT NULL, user_id INT UNSIGNED NULL, status VARCHAR(10) NOT NULL DEFAULT 'abierta', subtotal $m, discount $m, charges $m, tip $m, total $m, void_reason VARCHAR(255) NOT NULL DEFAULT '', opened_at DATETIME NOT NULL, closed_at DATETIME NULL, KEY (business_id,status), KEY (business_id,closed_at), KEY (mesa_id,status)",
    'events' => "$id, $b, order_id INT UNSIGNED NOT NULL UNIQUE, title VARCHAR(80) NOT NULL, date DATE NOT NULL, time TIME NULL, mode VARCHAR(10) NOT NULL DEFAULT 'recoger', phone VARCHAR(40) NOT NULL DEFAULT '', address VARCHAR(255) NOT NULL DEFAULT '', people INT UNSIGNED NULL, notes VARCHAR(1200) NOT NULL DEFAULT '', photo VARCHAR(60) NULL, token CHAR(32) NOT NULL DEFAULT '', code VARCHAR(12) NULL, valid_until DATE NULL, terms VARCHAR(1000) NOT NULL DEFAULT '', accepted_at DATETIME NULL, accepted_total DECIMAL(12,2) NULL, remind_days TINYINT NOT NULL DEFAULT 1, status VARCHAR(12) NOT NULL DEFAULT 'pendiente', notified TEXT NOT NULL, delivered_at DATETIME NULL, user_id INT UNSIGNED NULL, created_at DATETIME NOT NULL, KEY (business_id,status,date), KEY (business_id,date), KEY (token), UNIQUE KEY (code)",
    'event_images' => "$id, $b, event_id INT UNSIGNED NOT NULL, file VARCHAR(60) NOT NULL, KEY (event_id), KEY (file)",
    'event_msgs' => "$id, $b, event_id INT UNSIGNED NOT NULL, who VARCHAR(8) NOT NULL, body VARCHAR(1000) NOT NULL, user_id INT UNSIGNED NULL, seen TINYINT NOT NULL DEFAULT 0, created_at DATETIME NOT NULL, KEY (event_id), KEY (business_id,who,seen)",
    'event_dues' => "$id, $b, event_id INT UNSIGNED NOT NULL, date DATE NOT NULL, amount $m, KEY (event_id), KEY (business_id)",
    'order_guests' => "$id, order_id INT UNSIGNED NOT NULL, name VARCHAR(40) NOT NULL, token CHAR(32) NOT NULL DEFAULT '', color TINYINT NOT NULL DEFAULT 0, created_at DATETIME NOT NULL, KEY (order_id)",
    'order_items' => "$id, order_id INT UNSIGNED NOT NULL, product_id INT UNSIGNED NOT NULL, variant_id INT UNSIGNED NULL, units DECIMAL(12,2) NOT NULL DEFAULT 1, guest_id INT UNSIGNED NULL, name VARCHAR(190) NOT NULL, qty $m, price $m, cost DECIMAL(12,4) NOT NULL DEFAULT 0, notes VARCHAR(160) NOT NULL DEFAULT '', togo TINYINT NOT NULL DEFAULT 0, status VARCHAR(15) NOT NULL, stocked TINYINT NOT NULL DEFAULT 0, source VARCHAR(5) NOT NULL DEFAULT 'staff', user_id INT UNSIGNED NULL, created_at DATETIME NOT NULL, sent_at DATETIME NULL, KEY (order_id), KEY (status), KEY (product_id)",
    'order_charges' => "$id, order_id INT UNSIGNED NOT NULL, name VARCHAR(60) NOT NULL, amount $m, user_id INT UNSIGNED NULL, created_at DATETIME NOT NULL, KEY (order_id)",
    'payments' => "$id, $b, order_id INT UNSIGNED NOT NULL, guest_id INT UNSIGNED NULL, cash_session_id INT UNSIGNED NULL, amount $m, tip $m, received DECIMAL(12,2) NULL, method VARCHAR(15) NOT NULL, reference VARCHAR(80) NOT NULL DEFAULT '', voucher VARCHAR(60) NULL, status VARCHAR(12) NOT NULL DEFAULT 'confirmado', user_id INT UNSIGNED NULL, created_at DATETIME NOT NULL, KEY (order_id), KEY (cash_session_id), KEY (business_id,status)",
    'hits' => "$id, k CHAR(40) NOT NULL, created_at DATETIME NOT NULL, KEY (k,created_at), KEY (created_at)",
    'alerts' => "$id, $b, kind VARCHAR(10) NOT NULL, title VARCHAR(120) NOT NULL, body VARCHAR(200) NOT NULL DEFAULT '', order_id INT UNSIGNED NULL, mesa_id INT UNSIGNED NULL, call_id INT UNSIGNED NULL, user_id INT UNSIGNED NULL, done TINYINT NOT NULL DEFAULT 0, created_at DATETIME NOT NULL, KEY (business_id,done,created_at), KEY (order_id)",
    'push_subs' => "$id, $b, user_id INT UNSIGNED NOT NULL, hash CHAR(64) NOT NULL UNIQUE, endpoint TEXT NOT NULL, p256dh VARCHAR(120) NOT NULL, auth VARCHAR(40) NOT NULL, created_at DATETIME NOT NULL, KEY (business_id), KEY (user_id)",
    'calls' => "$id, $b, mesa_id INT UNSIGNED NOT NULL, order_id INT UNSIGNED NULL, kind VARCHAR(10) NOT NULL, detail VARCHAR(160) NOT NULL DEFAULT '', done TINYINT NOT NULL DEFAULT 0, created_at DATETIME NOT NULL, KEY (business_id,done), KEY (mesa_id)",
    ];
    val("SELECT GET_LOCK('pos_migrate',20)"); // dos visitas a la vez no deben actualizar dos veces
    foreach ($T as $n => $cols) db()->exec("CREATE TABLE IF NOT EXISTS `$n` ($cols) $o");
    $steps = [2 => ['ALTER TABLE orders ADD charges DECIMAL(12,2) NOT NULL DEFAULT 0 AFTER discount'],
        3 => ['ALTER TABLE order_items ADD variant_id INT UNSIGNED NULL AFTER product_id, ADD units DECIMAL(12,2) NOT NULL DEFAULT 1 AFTER variant_id, MODIFY name VARCHAR(190) NOT NULL'],
        4 => ['ALTER TABLE order_items ADD togo TINYINT NOT NULL DEFAULT 0 AFTER notes'],
        5 => ['ALTER TABLE users ADD role_id INT UNSIGNED NULL AFTER role'],
        6 => ['ALTER TABLE orders ADD split TINYINT NULL AFTER customer_id'],
        9 => ['ALTER TABLE products ADD supplier_id INT UNSIGNED NULL AFTER category_id'],
        11 => ["ALTER TABLE users ADD nav VARCHAR(255) NOT NULL DEFAULT '' AFTER role_id"]];
    $evc = "ALTER TABLE events ADD token CHAR(32) NOT NULL DEFAULT '' AFTER photo, ADD valid_until DATE NULL AFTER token, ADD terms VARCHAR(1000) NOT NULL DEFAULT '' AFTER valid_until, ADD accepted_at DATETIME NULL AFTER terms, ADD accepted_total DECIMAL(12,2) NULL AFTER accepted_at, ALTER status SET DEFAULT 'pendiente', ADD KEY (token)";
    $from = (int)val("SELECT v FROM settings WHERE k='schema'");
    foreach ($steps as $v => $sqls) if ($from && $from < $v) foreach ($sqls as $s) db()->exec($s);
    if ($from && $from < 12) { // cotizaciones: enlace para el cliente y varias imágenes
        if (!val("SELECT 1 FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='events' AND column_name='token'")) db()->exec($evc);
        q('INSERT INTO event_images (business_id,event_id,file) SELECT business_id,id,photo FROM events WHERE photo IS NOT NULL'); q('UPDATE events SET photo=NULL');
    }
    if ($from && $from < 13 && val("SELECT 1 FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='events' AND column_name='prep'")) { // los eventos ya no pasan por cocina
        db()->exec("ALTER TABLE events MODIFY notes VARCHAR(1200) NOT NULL DEFAULT ''"); q("UPDATE events SET notes=TRIM(CONCAT(prep,IF(notes<>'','\n',''),notes)) WHERE prep<>''"); db()->exec('ALTER TABLE events DROP prep');
        q("UPDATE order_items i JOIN events e ON e.order_id=i.order_id SET i.status=IF(e.status='entregado','entregado','programado') WHERE e.status IN ('programado','entregado') AND i.status IN ('pendiente','preparando','listo','entregado')");
    }
    if ($from && $from < 14 && !val("SELECT 1 FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='events' AND column_name='code'")) db()->exec('ALTER TABLE events ADD code VARCHAR(12) NULL AFTER token, ADD UNIQUE KEY (code)');
    foreach (rows('SELECT id FROM events WHERE code IS NULL') as $x) q('UPDATE events SET code=? WHERE id=?', [short_code(), $x['id']]);
    foreach (rows("SELECT id FROM events WHERE token=''") as $x) q('UPDATE events SET token=? WHERE id=?', [token(), $x['id']]);
    if ($from && $from < 5) { // los usuarios que ya existían pasan a los roles editables
        foreach (DEFAULT_ROLES as $n => $f) q('INSERT INTO roles (business_id,name,perms) SELECT id,?,? FROM businesses', [$n, $f]);
        q("UPDATE users u JOIN roles r ON r.business_id=u.business_id AND r.name=(CASE u.role WHEN 'cajero' THEN 'Cajero' WHEN 'mesero' THEN 'Mesero' WHEN 'cocina' THEN 'Cocina' END) SET u.role_id=r.id, u.role='personal'");
    }
    pset_save('schema', SCHEMA_VERSION); val("SELECT RELEASE_LOCK('pos_migrate')");
}
