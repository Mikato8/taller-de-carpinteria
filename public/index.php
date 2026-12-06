<?php

declare(strict_types=1);

use App\Core\Database;

require dirname(__DIR__) . '/app/bootstrap.php';

$ruta = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$ruta = '/' . trim($ruta, '/');

try {
    if ($ruta === '/api/salud') {
        $salud = Database::salud();

        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        http_response_code($salud['ok'] ? 200 : 503);

        echo json_encode([
            'ok' => $salud['ok'],
            'app' => config('version'),
            'kernel' => config('kernel'),
            'php' => PHP_VERSION,
            'entorno' => config('entorno'),
            'db' => $salud,
            'hora' => (new DateTimeImmutable('now'))->format('c'),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
        exit;
    }

    if ($ruta === '/') {
        $salud = Database::salud();
        require dirname(__DIR__) . '/views/landing.php';
        exit;
    }

    http_response_code(404);
    require dirname(__DIR__) . '/views/404.php';
} catch (Throwable $e) {
    error_log('web: ' . $e->getMessage());
    http_response_code(500);
    require dirname(__DIR__) . '/views/error.php';
}
