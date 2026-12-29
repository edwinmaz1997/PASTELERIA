<?php
/* Recordatorios de eventos aunque nadie tenga abierto el sistema. En cPanel, Cron Jobs, cada 15 minutos:
   wget -q -O /dev/null https://TU-DOMINIO/cron.php
   No muestra datos; llamarlo de más no repite avisos. */
require __DIR__ . '/app/boot.php'; require __DIR__ . '/app/events.php';
header('Content-Type: text/plain; charset=utf-8'); session_write_close();
foreach (rows("SELECT * FROM businesses WHERE status='activo'") as $x) if (membership_ok($x)) events_remind($x);
echo 'ok';
