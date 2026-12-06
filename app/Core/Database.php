<?php

declare(strict_types=1);

namespace App\Core;

use PDO;
use Throwable;

final class Database
{
    private static ?PDO $pdo = null;

    public static function pdo(): PDO
    {
        if (self::$pdo instanceof PDO) {
            return self::$pdo;
        }

        $host = Env::get('DB_HOST', 'localhost');
        $puerto = Env::get('DB_PORT', '3306');
        $nombre = (string) Env::get('DB_NAME', '');
        if ($nombre === '') {
            throw new \RuntimeException('DB_NAME no está configurado');
        }

        $dsn = "mysql:host={$host};port={$puerto};dbname={$nombre};charset=utf8mb4";
        $pdo = new PDO(
            $dsn,
            (string) Env::get('DB_USER', ''),
            (string) Env::get('DB_PASS', ''),
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_TIMEOUT => 5,
            ]
        );

        // MariaDB del hosting no viene estricta: sin esto, trunca en silencio.
        $pdo->exec("SET SESSION sql_mode = 'STRICT_TRANS_TABLES,NO_ENGINE_SUBSTITUTION'");

        return self::$pdo = $pdo;
    }

    /** @return array{ok:bool,motor?:string,tablas?:int,latencia_ms:float,error?:string} */
    public static function salud(): array
    {
        $inicio = hrtime(true);
        try {
            $pdo = self::pdo();
            $motor = (string) $pdo->query('SELECT VERSION()')->fetchColumn();
            $tablas = (int) $pdo->query(
                'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE()'
            )->fetchColumn();

            return [
                'ok' => true,
                'motor' => $motor,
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
