<?php

declare(strict_types=1);

namespace App\Domain\Kernel;

use InvalidArgumentException;

/**
 * Escritorio de tablero: tapa, dos costados, travesaño trasero y cajón opcional.
 * Modelo de cajas ortogonales, igual que el clóset.
 */
final class Escritorio
{
    /**
     * @param array<string, array> $materiales
     * @return list<array<string,mixed>>
     */
    public static function generar(array $spec, array $materiales): array
    {
        $cuerpo = $materiales[$spec['materiales']['cuerpo']] ?? null;
        if ($cuerpo === null) {
            throw new InvalidArgumentException('El material del cuerpo no está en el catálogo.');
        }
        $fondoMat = $materiales[$spec['materiales']['fondo']] ?? $cuerpo;
        $e = (int) ($cuerpo['espesor_mm'] ?? 18);
        $ef = (int) ($fondoMat['espesor_mm'] ?? 5);

        $ancho = (int) $spec['espacio']['ancho_mm'];
        $alto = (int) $spec['espacio']['alto_mm'];
        $fondo = (int) $spec['espacio']['fondo_mm'];
        $cajones = (int) $spec['parametros']['cajones'];

        if ($alto < 500) {
            throw new InvalidArgumentException('Un escritorio necesita al menos 500 mm de alto.');
        }
        if ($fondo < 350) {
            throw new InvalidArgumentException('Un escritorio necesita al menos 350 mm de fondo.');
        }

        $D = max(300, $fondo - 20);
        $cuerpoH = $alto - $e;
        $skuCuerpo = (string) $cuerpo['sku'];
        $skuFondo = (string) ($fondoMat['sku'] ?? $skuCuerpo);

        $paneles = [];
        $i = 1;
        $add = static function (
            string $etiqueta,
            string $rol,
            string $sku,
            int $largo,
            int $anchoP,
            int $espesor,
            string $veta,
            int $cantos,
            array $dim,
            array $posiciones,
            string $nota = ''
        ) use (&$paneles, &$i): void {
            $paneles[] = [
                'id' => sprintf('p%02d', $i++),
                'etiqueta' => $etiqueta,
                'rol' => $rol,
                'material_sku' => $sku,
                'largo_mm' => $largo,
                'ancho_mm' => $anchoP,
                'espesor_mm' => $espesor,
                'cantidad' => count($posiciones),
                'veta' => $veta,
                'cantos_mm' => $cantos,
                'notas' => $nota,
                'dim' => ['dx' => $dim[0], 'dy' => $dim[1], 'dz' => $dim[2]],
                'posiciones' => array_map(
                    static fn (array $q): array => ['x' => $q[0], 'y' => $q[1], 'z' => $q[2]],
                    $posiciones
                ),
            ];
        };

        $add(
            'tablero',
            'estructura',
            $skuCuerpo,
            $ancho,
            $fondo,
            $e,
            'largo',
            2 * ($ancho + $fondo),
            [$ancho, $e, $fondo],
            [[0, $alto - $e, 0]],
            'Tapa del escritorio; cantos vistos al frente y laterales.'
        );

        $add(
            'costados',
            'estructura',
            $skuCuerpo,
            $cuerpoH,
            $D,
            $e,
            'largo',
            $cuerpoH,
            [$e, $cuerpoH, $D],
            [[0, 0, 0], [$ancho - $e, 0, 0]],
            'Sostienen la tapa y el cajón.'
        );

        $add(
            'travesaño_trasero',
            'estructura',
            $skuCuerpo,
            $ancho - 2 * $e,
            100,
            $e,
            'largo',
            $ancho - 2 * $e,
            [$ancho - 2 * $e, 100, $e],
            [[$e, $alto - 200, $D - $e]],
            'Rigidiza el escritorio y oculta cables.'
        );

        if ($cajones > 0) {
            $anchoCajon = min(400, max(250, intdiv($ancho, 2) - $e));
            $largoCaja = max(200, $D - 80);
            $x = $ancho - $e - $anchoCajon;

            $frentes = [];
            $laterales = [];
            $cajas = [];
            $fondos = [];
            for ($k = 0; $k < $cajones; $k++) {
                $y = $alto - $e - 170 - $k * 165;
                if ($y < 20) {
                    throw new InvalidArgumentException('No caben tantos cajones en ese alto.');
                }
                $frentes[] = [$x, $y, $D];
                $laterales[] = [$x, $y + 10, 20];
                $laterales[] = [$x + $anchoCajon - $e, $y + 10, 20];
                $cajas[] = [$x + $e, $y + 10, 20];
                $cajas[] = [$x + $e, $y + 10, 20 + $largoCaja - $e];
                $fondos[] = [$x + $e, $y + 10, 20];
            }

            $add(
                'cajon_frente',
                'cajon',
                $skuCuerpo,
                $anchoCajon,
                160,
                $e,
                'largo',
                2 * ($anchoCajon + 160),
                [$anchoCajon, 160, $e],
                $frentes,
                'Frente sobrepuesto.'
            );
            $add(
                'cajon_laterales',
                'cajon',
                $skuCuerpo,
                $largoCaja,
                140,
                $e,
                'largo',
                $largoCaja,
                [$e, 140, $largoCaja],
                $laterales,
                'Caja del cajón.'
            );
            $add(
                'cajon_frente_trasero',
                'cajon',
                $skuCuerpo,
                $anchoCajon - 2 * $e,
                140,
                $e,
                'largo',
                $anchoCajon - 2 * $e,
                [$anchoCajon - 2 * $e, 140, $e],
                $cajas,
                'Caja del cajón.'
            );
            $add(
                'cajon_fondo',
                'cajon',
                $skuFondo,
                $anchoCajon - 2 * $e,
                $largoCaja,
                $ef,
                'ninguna',
                0,
                [$anchoCajon - 2 * $e, $ef, $largoCaja],
                $fondos,
                'Fondo del cajón.'
            );
        }

        return $paneles;
    }
}
