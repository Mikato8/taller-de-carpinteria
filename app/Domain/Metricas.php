<?php

declare(strict_types=1);

namespace App\Domain;

/**
 * Métricas agregadas del despiece.
 */
final class Metricas
{
    /** @param list<array<string,mixed>> $paneles */
    public static function calcular(array $paneles): array
    {
        $piezas = 0;
        $area = 0.0;
        $canto = 0.0;
        foreach ($paneles as $p) {
            $cantidad = (int) $p['cantidad'];
            $piezas += $cantidad;
            $area += ($p['largo_mm'] * $p['ancho_mm'] * $cantidad) / 1_000_000;
            $canto += ($p['cantos_mm'] * $cantidad) / 1000;
        }

        return [
            'paneles' => count($paneles),
            'piezas' => $piezas,
            'area_piezas_m2' => round($area, 3),
            'canto_m' => round($canto, 2),
        ];
    }
}
