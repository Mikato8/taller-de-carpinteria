<?php

declare(strict_types=1);

namespace App\Domain\IA;

use RuntimeException;

final class Crypto
{
    private static function clave(): string
    {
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
        $clave = self::clave();
        if (function_exists('openssl_encrypt')) {
            $iv = random_bytes(12);
            $tag = '';
            $cifrado = openssl_encrypt($texto, 'aes-256-gcm', $clave, OPENSSL_RAW_DATA, $iv, $tag, '', 'tallerabierto');
            if ($cifrado === false || strlen($tag) !== 16) {
                throw new RuntimeException('No se pudo cifrar la clave con OpenSSL.');
            }
            return 'v2:' . base64_encode($iv . $tag . $cifrado);
        }
        if (function_exists('sodium_crypto_secretbox')) {
            $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
            $cifrado = sodium_crypto_secretbox($texto, $nonce, self::clave());
            return 'v1:' . base64_encode($nonce . $cifrado);
        }
        throw new RuntimeException('El servidor no tiene OpenSSL ni sodium para cifrar claves.');
    }

    public static function descifrar(string $paquete): string
    {
        if (str_starts_with($paquete, 'v2:')) {
            $bin = base64_decode(substr($paquete, 3), true);
            if ($bin === false || strlen($bin) <= 28) {
                throw new RuntimeException('Clave cifrada dañada.');
            }
            $iv = substr($bin, 0, 12);
            $tag = substr($bin, 12, 16);
            $cifrado = substr($bin, 28);
            $texto = openssl_decrypt($cifrado, 'aes-256-gcm', self::clave(), OPENSSL_RAW_DATA, $iv, $tag, 'tallerabierto');
            if ($texto === false) {
                throw new RuntimeException('No se pudo descifrar la clave. Revisa APP_KEY.');
            }
            return $texto;
        }
        if (str_starts_with($paquete, 'v1:')) {
            if (!function_exists('sodium_crypto_secretbox_open')) {
                throw new RuntimeException('Esta clave usa sodium y el servidor no lo tiene.');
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
        throw new RuntimeException('Formato de clave cifrada no reconocido.');
    }
}
