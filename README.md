# Mesa Lista (repo PASTELERIA)

POS con gestión de mesas para varios negocios. PHP 7.4 + MySQL, sin dependencias en el servidor.

- `install.php`: instalador, se bloquea al terminar. Guarda la conexión en `config/config.local.php` (solo en el servidor).
- `index.php?p=...`: panel. Páginas en `app/pages/`.
- `api.php`: mesas, pedidos, cocina y cobros. Lógica en `app/orders.php`.
- `menu.php` y `menu_api.php`: menú QR del cliente.
- `app/schema.php`: tablas. Al cambiar el esquema, subir `SCHEMA_VERSION`; se actualiza solo.

Deploy automático por FTPS a `delcastillo.nuevaexpress.com` en cada push a `main`. No toca `config/config.local.php` ni `uploads/`.

## Eventos programados
`app/events.php`, `app/pages/eventos.php`. Cada evento tiene un pedido `orders.type='evento'`; solo lo ve el propietario. Empieza `pendiente` (cotización) y pasa a `programado` al confirmarla. `cotizacion/nombre-CLAVE` (o `cotizacion.php?c=CLAVE` si el servidor no admite reescritura) es la página pública del cliente (ver, PDF, mensajes, aceptar); el PDF usa FPDF (`app/fpdf`). Los recordatorios se revisan cuando alguien tiene abierto el sistema. Para que salgan aunque nadie lo tenga abierto, crear en cPanel un Cron Job cada 15 minutos:

    wget -q -O /dev/null https://delcastillo.nuevaexpress.com/sis/cron.php

