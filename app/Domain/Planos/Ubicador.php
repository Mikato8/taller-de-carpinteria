<?php

declare(strict_types=1);

namespace App\Domain\Planos;

final class Ubicador
{
    /**
     * Da posiciones 3D a piezas que no las tienen (plantillas y planes).
     * Es un acomodo de despiece: no pretende ser el mueble ensamblado.
     *
     * @param list<array<string,mixed>> $paneles
     * @return list<array<string,mixed>>
     */
    public static function asignar(array $paneles): array
    {
        $hayPosiciones = false;
        $numero = 1;
        foreach ($paneles as &$panel) {
            $panel['numero'] = $numero++;
            if (($panel['posiciones'] ?? []) !== []) {
                $hayPosiciones = true;
            }
        }
        unset($panel);
        if ($hayPosiciones) {
            return $paneles;
        }

        $x = 0;
        $z = 0;
        $fondoFila = 0;
        $maxAncho = 2400;
        $separacion = 40;
        $salida = [];

        foreach ($paneles as $panel) {
            $dim = $panel['dim'] ?? [];
            $dx = max(1, (int) ($dim['dx'] ?? $panel['largo_mm'] ?? 100));
            $dy = max(1, (int) ($dim['dy'] ?? $panel['espesor_mm'] ?? 18));
            $dz = max(1, (int) ($dim['dz'] ?? $panel['ancho_mm'] ?? 100));
            $cantidad = max(1, (int) ($panel['cantidad'] ?? 1));
            $posiciones = [];

            for ($i = 0; $i < $cantidad; $i++) {
                if ($x > 0 && $x + $dx > $maxAncho) {
                    $x = 0;
                    $z += $fondoFila + $separacion;
                    $fondoFila = 0;
                }
                $posiciones[] = ['x' => $x, 'y' => 0, 'z' => $z];
                $x += $dx + $separacion;
                $fondoFila = max($fondoFila, $dz);
            }

            $panel['posiciones'] = $posiciones;
            $salida[] = $panel;
        }

        return $salida;
    }
}
