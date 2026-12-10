<?php

declare(strict_types=1);

namespace App\Domain\Razonamiento;

use App\Core\Database;
use App\Domain\IA\Crypto;
use Throwable;

final class VisionEndpoint
{
    private static ?array $cache = null;
    private static bool $cargado = false;

    public static function guardar(string $url, string $token, string $modelo): void
    {
        $url = rtrim(trim($url), '/');
        if (!preg_match('#^https://[^/]+#i', $url)) {
            throw new \InvalidArgumentException('La URL del túnel debe ser HTTPS.');
        }
        if (mb_strlen($token) < 16) {
            throw new \InvalidArgumentException('Token de visión demasiado corto.');
        }
        $pdo = Database::pdo();
        $pdo->prepare(
            'INSERT INTO vision_endpoint (id, url, token_cifrado, modelo, actualizado_en)
             VALUES (1, ?, ?, ?, CURRENT_TIMESTAMP(3))
             ON CONFLICT (id) DO UPDATE SET url = EXCLUDED.url,
                 token_cifrado = EXCLUDED.token_cifrado,
                 modelo = EXCLUDED.modelo,
                 actualizado_en = CURRENT_TIMESTAMP(3)'
        )->execute([$url, Crypto::cifrar($token), mb_substr($modelo, 0, 120)]);
        self::$cache = null;
        self::$cargado = false;
    }

    /** @return array{url:string,token:string,modelo:string}|null */
    public static function obtener(): ?array
    {
        if (self::$cargado) {
            return self::$cache;
        }
        self::$cargado = true;
        try {
            $fila = Database::pdo()->query('SELECT url, token_cifrado, modelo FROM vision_endpoint WHERE id = 1 LIMIT 1')->fetch();
            if (!$fila) {
                return self::$cache = null;
            }
            self::$cache = [
                'url' => (string) $fila['url'],
                'token' => Crypto::descifrar((string) $fila['token_cifrado']),
                'modelo' => (string) $fila['modelo'],
            ];
            return self::$cache;
        } catch (Throwable $e) {
            return self::$cache = null;
        }
    }
}
