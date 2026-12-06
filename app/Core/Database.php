<?php

declare(strict_types=1);

namespace App\Core;

use PDO;
use RuntimeException;
use Throwable;

final class Database
{
    private static ?PDO $pdo = null;
    private static ?string $driver = null;

    public static function pdo(): PDO
    {
        if (self::$pdo instanceof PDO) {
            return self::$pdo;
        }

        $url = Env::get('DATABASE_URL');
        $opciones = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];

        if (is_string($url) && preg_match('#^postgres(ql)?://#', $url) === 1) {
            $partes = parse_url($url);
            if ($partes === false || empty($partes['host'])) {
                throw new RuntimeException('DATABASE_URL de Postgres no es válida');
            }
            $host = (string) $partes['host'];
            $puerto = (int) ($partes['port'] ?? 5432);
            $nombre = ltrim((string) ($partes['path'] ?? ''), '/');
            if ($nombre === '') {
                throw new RuntimeException('DATABASE_URL no incluye la base de datos');
            }

            parse_str((string) ($partes['query'] ?? ''), $consulta);
            $sslmode = (string) ($consulta['sslmode'] ?? 'require');
            $dsn = "pgsql:host={$host};port={$puerto};dbname={$nombre};sslmode={$sslmode}";
            $usuario = urldecode((string) ($partes['user'] ?? ''));
            $clave = urldecode((string) ($partes['pass'] ?? ''));

            try {
                $pdo = new PDO($dsn, $usuario, $clave, $opciones);
            } catch (\PDOException $e) {
                // libpq vieja (Hostinger) no soporta SNI: Neon pide el endpoint ID.
                $endpoint = preg_replace('/-pooler$/', '', explode('.', $host)[0]);
                if (
                    !str_starts_with($endpoint, 'ep-')
                    || (!str_contains($e->getMessage(), 'Endpoint ID') && !str_contains($e->getMessage(), 'SNI'))
                ) {
                    throw $e;
                }
                $pdo = new PDO($dsn . ';options=endpoint=' . $endpoint, $usuario, $clave, $opciones);
            }

            $pdo->exec("SET client_encoding TO 'UTF8'");
            self::$driver = 'pgsql';

            return self::$pdo = $pdo;
        }

        $host = Env::get('DB_HOST', 'localhost');
        $puerto = Env::get('DB_PORT', '3306');
        $nombre = (string) Env::get('DB_NAME', '');
        if ($nombre === '') {
            throw new RuntimeException('Ni DATABASE_URL ni DB_NAME están configurados');
        }

        $dsn = "mysql:host={$host};port={$puerto};dbname={$nombre};charset=utf8mb4";
        $opciones[PDO::ATTR_TIMEOUT] = 5;
        $pdo = new PDO(
            $dsn,
            (string) Env::get('DB_USER', ''),
            (string) Env::get('DB_PASS', ''),
            $opciones
        );

        // MariaDB del hosting no viene estricta: sin esto, trunca en silencio.
        $pdo->exec("SET SESSION sql_mode = 'STRICT_TRANS_TABLES,NO_ENGINE_SUBSTITUTION'");
        self::$driver = 'mysql';

        return self::$pdo = $pdo;
    }

    public static function driverName(): string
    {
        if (self::$driver !== null) {
            return self::$driver;
        }
        return (string) self::pdo()->getAttribute(PDO::ATTR_DRIVER_NAME);
    }

    public static function ultimoId(PDO $pdo): int
    {
        if (self::driverName() === 'pgsql') {
            return (int) $pdo->query('SELECT lastval()')->fetchColumn();
        }
        return (int) $pdo->lastInsertId();
    }

    /** @return array{ok:bool,motor?:string,driver?:string,tablas?:int,latencia_ms:float,error?:string} */
    public static function salud(): array
    {
        $inicio = hrtime(true);
        try {
            $pdo = self::pdo();
            $driver = self::driverName();
            $motor = (string) $pdo->query('SELECT VERSION()')->fetchColumn();
            $sql = $driver === 'pgsql'
                ? "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = 'public'"
                : 'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE()';
            $tablas = (int) $pdo->query($sql)->fetchColumn();

            return [
                'ok' => true,
                'motor' => $motor,
                'driver' => $driver,
                'tablas' => $tablas,
                'latencia_ms' => round((hrtime(true) - $inicio) / 1e6, 1),
            ];
        } catch (Throwable $e) {
            error_log('salud: ' . $e->getMessage());

            return [
                'ok' => false,
                'error' => 'sin conexión a la base',
                'latencia_ms' => round((hrtime(true) - $inicio) / 1e6, 1),
            ];
        }
    }
}
