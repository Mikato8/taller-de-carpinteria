<?php

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

$opciones = getopt('', ['url:', 'token:', 'modelo:']);
try {
    App\Domain\Razonamiento\VisionEndpoint::guardar(
        (string) ($opciones['url'] ?? ''),
        (string) ($opciones['token'] ?? ''),
        (string) ($opciones['modelo'] ?? 'moondream:1.8b')
    );
    echo "Endpoint de visión registrado.\n";
    exit(0);
} catch (Throwable $e) {
    fwrite(STDERR, 'Error: ' . $e->getMessage() . "\n");
    exit(1);
}
