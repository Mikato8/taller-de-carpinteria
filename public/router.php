<?php
/**
 * Router para el servidor embebido de PHP (solo desarrollo local).
 * Uso: php -S 127.0.0.1:8099 -t public public/router.php
 */
$ruta = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$archivo = __DIR__ . $ruta;

if ($ruta !== '/' && is_file($archivo)) {
    return false;
}

require __DIR__ . '/index.php';
