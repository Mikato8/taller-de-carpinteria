<?php

declare(strict_types=1);

namespace App\Domain\Planos;

final class Ensamble3D
{
    /**
     * Aplica posiciones de ensamble conocidas a las piezas de una plantilla.
     * Si no hay definición, deja el despiece automático.
     *
     * @param list<array<string,mixed>> $paneles
     * @return array{paneles:list<array<string,mixed>>,aplicado:bool}
     */
    public static function aplicar(?string $clave, array $paneles): array
    {
        $definiciones = require BASE_PATH . '/config/ensamble.php';
        $definicion = $clave !== null ? ($definiciones[$clave] ?? null) : null;
        if (!is_array($definicion)) {
            return ['paneles' => $paneles, 'aplicado' => false];
        }

        return self::aplicarReglas($definicion['piezas'] ?? [], $paneles);
    }

    /** @param array<string,mixed> $definicion @param list<array<string,mixed>> $paneles */
    public static function aplicarDefinicion(array $definicion, array $paneles): array
    {
        return self::aplicarReglas($definicion['ensamble']['piezas'] ?? [], $paneles);
    }

    /**
     * @param array<string,mixed> $reglas
     * @param list<array<string,mixed>> $paneles
     * @return array{paneles:list<array<string,mixed>>,aplicado:bool}
     */
    public static function aplicarReglas(array $reglas, array $paneles): array
    {
        $aplicado = false;
        foreach ($paneles as &$panel) {
            $etiqueta = (string) ($panel['etiqueta'] ?? '');
            $regla = $reglas[$etiqueta] ?? null;
            if (!is_array($regla)) {
                continue;
            }
            $dim = $regla['dim'] ?? null;
            $posiciones = $regla['pos'] ?? null;
            if (!is_array($dim) || count($dim) !== 3 || !is_array($posiciones) || $posiciones === []) {
                continue;
            }
            $panel['dim'] = ['dx' => (int) $dim[0], 'dy' => (int) $dim[1], 'dz' => (int) $dim[2]];
            $cantidad = max(1, (int) ($panel['cantidad'] ?? 1));
            $normalizadas = [];
            foreach (array_slice($posiciones, 0, $cantidad) as $posicion) {
                if (is_array($posicion) && count($posicion) >= 3) {
                    $normalizadas[] = ['x' => (int) $posicion[0], 'y' => (int) $posicion[1], 'z' => (int) $posicion[2]];
                }
            }
            while (count($normalizadas) < $cantidad && $normalizadas !== []) {
                $normalizadas[] = end($normalizadas);
            }
            if ($normalizadas !== []) {
                $panel['posiciones'] = $normalizadas;
                $aplicado = true;
            }
        }
        unset($panel);

        return ['paneles' => $paneles, 'aplicado' => $aplicado];
    }
}
