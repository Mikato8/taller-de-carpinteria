<?php

declare(strict_types=1);

namespace App\Domain\IA;

use RuntimeException;

final class Crypto
{
    private static function clave(): string
    {
        if (!function_exists('sodium_crypto_secretbox')) {
            throw new RuntimeException('Falta la extensión sodium para cifrar claves.');
        }
        $raw = (string) (getenv('APP_KEY') ?: '');
        if (str_starts_with($raw, 'base64:')) {
            $raw = (string) base64_decode(substr($raw, 7), true);
        }
        if (strlen($raw) < 32) {
            throw new RuntimeException('Falta APP_KEY válida (32 bytes en base64) para cifrar claves.');
        }
        return hash('sha256', $raw, true);
    }

    public static function cifrar(string $texto): string
    {
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $cifrado = sodium_crypto_secretbox($texto, $nonce, self::clave());
        return 'v1:' . base64_encode($nonce . $cifrado);
    }

    public static function descifrar(string $paquete): string
    {
        if (!str_starts_with($paquete, 'v1:')) {
            throw new RuntimeException('Formato de clave cifrada no reconocido.');
        }
        $bin = base64_decode(substr($paquete, 3), true);
        if ($bin === false || strlen($bin) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) {
            throw new RuntimeException('Clave cifrada dañada.');
        }
        $nonce = substr($bin, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $cifrado = substr($bin, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $texto = sodium_crypto_secretbox_open($cifrado, $nonce, self::clave());
        if ($texto === false) {
            throw new RuntimeException('No se pudo descifrar la clave. Revisa APP_KEY.');
        }
        return $texto;
    }
}
