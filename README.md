# Mesa Lista (repo PASTELERIA)

POS con gestión de mesas para varios negocios. PHP 7.4 + MySQL, sin dependencias en el servidor.

- `install.php`: instalador, se bloquea al terminar. Guarda la conexión en `config/config.local.php` (solo en el servidor).
- `index.php?p=...`: panel. Páginas en `app/pages/`.
- `api.php`: mesas, pedidos, cocina y cobros. Lógica en `app/orders.php`.
- `menu.php` y `menu_api.php`: menú QR del cliente.
- `app/schema.php`: tablas. Al cambiar el esquema, subir `SCHEMA_VERSION`; se actualiza solo.

Deploy automático por FTPS a `delcastillo.nuevaexpress.com` en cada push a `main`. No toca `config/config.local.php` ni `uploads/`.
