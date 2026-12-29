<?php
/* Enlace corto de la cotización: cotizacion/nombre-del-evento-CLAVE. Lo atiende cotizacion.php, como si estuviera en la carpeta principal. */
$_SERVER['SCRIPT_NAME'] = rtrim(str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME']))), '/') . '/cotizacion.php';
define('ENLACE_CORTO', 1);
require dirname(__DIR__) . '/cotizacion.php';
