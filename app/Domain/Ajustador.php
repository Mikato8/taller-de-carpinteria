<?php

declare(strict_types=1);

namespace App\Domain;

use InvalidArgumentException;

/**
 * Equivalente web de magicResizer (Woodworking, MIT): llevar el mueble a un
 * destino (el hueco) con holguras y recalcular la distribución.
 * No copia código del workbench; implementa la misma idea funcional.
 */
final class Ajustador
{
    /**
     * @return array{spec:array<string,mixed>,notas:list<string>}
     */
    public static function alHueco(array $spec, int $huecoAncho, int $huecoAlto): array
    {
        if ($huecoAncho < 300 || $huecoAncho > 5000) {
            throw new InvalidArgumentException('El ancho del hueco debe estar entre 300 y 5000 mm.');
        }
        if ($huecoAlto < 300 || $huecoAlto > 3500) {
            throw new InvalidArgumentException('El alto del hueco debe estar entre 300 y 3500 mm.');
        }

        $holgura = (int) ($spec['parametros']['holgura_mm'] ?? 2);
        $zocalo = (int) ($spec['parametros']['zocalo_mm'] ?? 0);
        $ancho = max(300, min(4000, $huecoAncho - 2 * $holgura));
        $alto = max(300, min(3000, $huecoAlto));

        if ($alto - $zocalo < 400) {
            throw new InvalidArgumentException('El alto del hueco no deja espacio útil después del zócalo.');
        }

        $tipo = (string) ($spec['tipo'] ?? 'closet');
        $altoOriginal = (int) $spec['espacio']['alto_mm'];
        if ($tipo === 'escritorio') {
            $alto = $altoOriginal;
            $modulos = 1;
            $puertas = 0;
        } else {
            $objetivo = $tipo === 'librero' ? 450 : 600;
            $modulos = max(1, min(6, (int) round($ancho / $objetivo)));
            $puertas = (int) ($spec['parametros']['puertas'] ?? 0) > 0 ? $modulos : 0;
        }

        $spec['espacio']['ancho_mm'] = $ancho;
        $spec['espacio']['alto_mm'] = $alto;
        $spec['parametros']['modulos'] = $modulos;
        $spec['parametros']['puertas'] = $puertas;
        if ($tipo === 'escritorio') {
            $spec['parametros']['entrepanos'] = 0;
            $spec['parametros']['zocalo_mm'] = 0;
        }

        $notas = [
            "Ancho: {$ancho} mm (hueco {$huecoAncho} − 2 × {$holgura} mm de holgura)",
            $tipo === 'escritorio'
                ? "Alto: {$alto} mm (se conserva; el hueco alto no aplica al escritorio)"
                : "Alto: {$alto} mm (hueco {$huecoAlto} mm)",
            "Módulos: {$modulos}" . ($puertas > 0 ? " · puertas: {$puertas}" : ' · sin puertas'),
        ];

        return ['spec' => $spec, 'notas' => $notas];
    }
}
