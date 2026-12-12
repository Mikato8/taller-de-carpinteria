<?php
declare(strict_types=1);

namespace TallerAbierto\Core;

use PDO;

final class Db
{
    private static ?PDO $pdo = null;

    public static function conexion(): PDO
    {
        if (self::$pdo instanceof PDO) {
            return self::$pdo;
        }
        $url = Env::get('DATABASE_URL');
        if (!$url) {
            throw new \RuntimeException('Falta DATABASE_URL');
        }
        $partes = parse_url($url);
        if ($partes === false || !isset($partes['host'], $partes['path'])) {
            throw new \RuntimeException('DATABASE_URL inválida');
        }
        $ssl = 'require';
        if (!empty($partes['query'])) {
            parse_str($partes['query'], $query);
            if (!empty($query['sslmode'])) {
                $ssl = (string) $query['sslmode'];
            }
        }
        $dsn = sprintf(
            'pgsql:host=%s;port=%d;dbname=%s;sslmode=%s',
            $partes['host'],
            (int) ($partes['port'] ?? 5432),
            ltrim($partes['path'], '/'),
            $ssl
        );
        $pdo = new PDO($dsn, urldecode($partes['user'] ?? ''), urldecode($partes['pass'] ?? ''), [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        $pdo->exec("SET client_encoding TO 'UTF8'");
        try {
            $pdo->exec('DEALLOCATE ALL');
        } catch (\Throwable $e) {
            // Si el pool no lo permite, seguimos: la consulta siguiente crea su plan.
        }
        return self::$pdo = $pdo;
    }

    /** @return array<int,array<string,mixed>> */
    public static function todos(string $sql, array $parametros = []): array
    {
        $stmt = self::conexion()->prepare($sql);
        $stmt->execute($parametros);
        return $stmt->fetchAll();
    }

    /** @return array<string,mixed>|null */
    public static function uno(string $sql, array $parametros = []): ?array
    {
        $stmt = self::conexion()->prepare($sql);
        $stmt->execute($parametros);
        $fila = $stmt->fetch();
        return $fila === false ? null : $fila;
    }

    public static function ejecutar(string $sql, array $parametros = []): void
    {
        $stmt = self::conexion()->prepare($sql);
        $stmt->execute($parametros);
    }

    public static function insertar(string $sql, array $parametros = []): int
    {
        self::ejecutar($sql, $parametros);
        return (int) self::conexion()->lastInsertId();
    }
}
