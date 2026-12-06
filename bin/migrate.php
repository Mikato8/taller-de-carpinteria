<?php
/**
 * Aplica database/schema.sql contra la base configurada.
 * Uso local:  php bin/migrate.php
 * Uso remoto: cd ~/domains/<sitio>/public_html && php bin/migrate.php
 *
 * No necesita Composer ni el bootstrap de la app: lee .env y usa PDO.
 * Es idempotente: CREATE TABLE IF NOT EXISTS + INSERT ... WHERE NOT EXISTS.
 */

declare(strict_types=1);

$raiz = dirname(__DIR__);

function cargarEnv(string $ruta): void
{
    if (!is_file($ruta)) {
        return;
    }
    foreach (file($ruta, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $linea) {
        $linea = trim($linea);
        if ($linea === '' || str_starts_with($linea, '#') || !str_contains($linea, '=')) {
            continue;
        }
        [$clave, $valor] = explode('=', $linea, 2);
        $clave = trim($clave);
        $valor = trim($valor, " \t\n\r\0\x0B\"'");
        if (getenv($clave) === false) {
            putenv("$clave=$valor");
        }
    }
}

cargarEnv($raiz . '/.env');
cargarEnv(dirname($raiz) . '/.env');

$host = getenv('DB_HOST') ?: 'localhost';
$nombre = getenv('DB_NAME') ?: '';
$usuario = getenv('DB_USER') ?: '';
$clave = getenv('DB_PASS') ?: '';

if ($nombre === '' || $usuario === '') {
    fwrite(STDERR, "Faltan DB_NAME o DB_USER en .env\n");
    exit(1);
}

try {
    $pdo = new PDO(
        "mysql:host={$host};dbname={$nombre};charset=utf8mb4",
        $usuario,
        $clave,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (Throwable $e) {
    fwrite(STDERR, "No se pudo conectar: {$e->getMessage()}\n");
    exit(1);
}

// MariaDB por defecto no es estricta: activarlo evita truncamientos silenciosos.
$pdo->exec("SET SESSION sql_mode = 'STRICT_TRANS_TABLES,NO_ENGINE_SUBSTITUTION'");

$sql = (string) file_get_contents($raiz . '/database/schema.sql');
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

$aplicadas = 0;
$dryRun = in_array('--dry-run', $argv ?? [], true);
foreach ($sentencias as $sentencia) {
    if ($dryRun) {
        $aplicadas++;
        continue;
    }
    try {
        $pdo->exec($sentencia);
        $aplicadas++;
    } catch (Throwable $e) {
        fwrite(STDERR, "Fallo al aplicar:\n" . substr($sentencia, 0, 120) . "…\n" . $e->getMessage() . "\n");
        exit(1);
    }
}

if ($dryRun) {
    echo "Dry run: {$aplicadas} sentencias listas (no se ejecutó nada).\n";
    exit(0);
}

$tablas = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
echo "Esquema aplicado: {$aplicadas} sentencias, " . count($tablas) . " tablas.\n";
echo 'Motor: ' . $pdo->query('SELECT VERSION()')->fetchColumn() . "\n";
