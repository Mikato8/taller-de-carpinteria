<?php

declare(strict_types=1);

namespace App\Domain\Kernel;

final class Mueble
{
    /**
     * Despacha al motor del tipo de mueble.
     *
     * @param array<string,mixed> $spec
     * @param array<string, array> $materiales
     * @return list<array<string,mixed>>
     */
    public static function generar(array $spec, array $materiales): array
    {
        return match ($spec['tipo'] ?? 'closet') {
            'escritorio' => Escritorio::generar($spec, $materiales),
            'plantilla' => \App\Domain\Plantillas\Generador::generar($spec, $materiales),
            default => Closet::generar($spec, $materiales),
        };
    }
}
