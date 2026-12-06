<?php

declare(strict_types=1);

namespace App\Domain\Plantillas;

final class Catalogo
{
    private static ?array $datos = null;

    /** @return array<string,array<string,mixed>> */
    public static function datos(): array
    {
        if (self::$datos === null) {
            self::$datos = require BASE_PATH . '/config/plantillas.php';
        }
        return self::$datos;
    }

    /** @return array<string,mixed>|null */
    public static function definicion(?string $clave): ?array
    {
        if ($clave === null || $clave === '') {
            return null;
        }
        return self::datos()[$clave] ?? null;
    }

    /** @return array<string,array<string,mixed>> */
    public static function listar(): array
    {
        return self::datos();
    }
}
