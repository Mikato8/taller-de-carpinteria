<?php

declare(strict_types=1);

/**
 * Aplica el esquema según el motor configurado:
 *   - DATABASE_URL postgres://…  → database/schema.pgsql.sql
 *   - DB_* MariaDB               → database/schema.sql
 *
 * Uso: php bin/migrate.php [--dry-run]
 */

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Database;

try {
    $pdo = Database::pdo();
} catch (Throwable $e) {
    fwrite(STDERR, 'No se pudo conectar: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}

$driver = Database::driverName();
$archivo = BASE_PATH . ($driver === 'pgsql' ? '/database/schema.pgsql.sql' : '/database/schema.sql');

if (!is_file($archivo)) {
    fwrite(STDERR, "Falta el esquema: {$archivo}" . PHP_EOL);
    exit(1);
}

$sql = (string) file_get_contents($archivo);
$sentencias = [];
$buffer = '';
foreach (explode("\n", $sql) as $linea) {
    $limpia = trim($linea);
    if ($limpia === '' || str_starts_with($limpia, '--')) {
        continue;
    }
    $buffer .= $linea . "\n";
    if (str_ends_with($limpia, ';')) {
        $sentencias[] = rtrim(trim($buffer), ';');
        $buffer = '';
    }
}

$dryRun = in_array('--dry-run', $argv ?? [], true);
$ok = 0;
foreach ($sentencias as $sentencia) {
    if ($dryRun) {
        $ok++;
        continue;
    }
    try {
        $pdo->exec($sentencia);
        $ok++;
    } catch (Throwable $e) {
        fwrite(STDERR, 'Fallo al aplicar:' . PHP_EOL . substr($sentencia, 0, 140) . '…' . PHP_EOL . $e->getMessage() . PHP_EOL);
        exit(1);
    }
}

if ($dryRun) {
    echo "Dry run ({$driver}): {$ok} sentencias listas (no se ejecutó nada)." . PHP_EOL;
    exit(0);
}

$tablas = $driver === 'pgsql'
    ? (int) $pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = 'public'")->fetchColumn()
    : (int) $pdo->query('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE()')->fetchColumn();

echo "Esquema aplicado ({$driver}): {$ok} sentencias, {$tablas} tablas." . PHP_EOL;
echo 'Motor: ' . $pdo->query('SELECT version()')->fetchColumn() . PHP_EOL;
