<?php

declare(strict_types=1);

namespace App\Domain\Corte;

use InvalidArgumentException;

/**
 * Optimizador de corte por guillotina en dos etapas.
 * Respeta kerf, orilla, veta y rotación; el resultado se puede cortar
 * con una escuadradora (todos los cortes son pasantes).
 */
final class Guillotina
{
    /**
     * @param list<array<string, mixed>> $paneles
     * @param array<string, array> $materiales
     * @param array{kerf_mm?:float,orilla_mm?:int} $opciones
     * @return array{tableros:list<array>,resumen:array}
     */
    public static function optimizar(array $paneles, array $materiales, array $opciones = []): array
    {
        $kerf = max(0.0, (float) ($opciones['kerf_mm'] ?? 3.2));
        $orilla = max(0, (int) ($opciones['orilla_mm'] ?? 10));

        $grupos = [];
        foreach ($paneles as $panel) {
            $sku = (string) $panel['material_sku'];
            $clave = $sku . '|' . $panel['espesor_mm'];
            for ($i = 1; $i <= (int) $panel['cantidad']; $i++) {
                $grupos[$clave][] = [
                    'id' => $panel['id'] . '-' . $i,
                    'etiqueta' => $panel['etiqueta'],
                    'rol' => $panel['rol'],
                    'material_sku' => $sku,
                    'largo_mm' => (int) $panel['largo_mm'],
                    'ancho_mm' => (int) $panel['ancho_mm'],
                    'veta' => (string) $panel['veta'],
                ];
            }
        }

        $tableros = [];
        $indice = 0;
        $metros = 0.0;
        $sobrantesTotal = 0.0;
        $cortesTotal = 0;

        foreach ($grupos as $piezas) {
            $sku = (string) $piezas[0]['material_sku'];
            $mat = $materiales[$sku] ?? [];
            $largoTablero = (int) ($mat['largo_mm'] ?? 2440);
            $anchoTablero = (int) ($mat['ancho_mm'] ?? 1220);
            $utilW = $largoTablero - 2 * $orilla;
            $utilH = $anchoTablero - 2 * $orilla;

            if ($utilW < 100 || $utilH < 100) {
                throw new InvalidArgumentException("El tablero de {$sku} es demasiado pequeño.");
            }

            usort($piezas, static function (array $a, array $b): int {
                $ma = max($a['largo_mm'], $a['ancho_mm']);
                $mb = max($b['largo_mm'], $b['ancho_mm']);
                if ($ma !== $mb) {
                    return $mb <=> $ma;
                }
                $aa = $a['largo_mm'] * $a['ancho_mm'];
                $ab = $b['largo_mm'] * $b['ancho_mm'];
                return $ab <=> $aa ?: strcmp($a['id'], $b['id']);
            });

            // Si todas las piezas caben en un formato menor, usar un retazo
            // en vez de comprar una hoja completa.
            $unico = self::intentarUnTablero($piezas, $sku, $largoTablero, $anchoTablero, $kerf, $orilla);
            if ($unico !== null) {
                $unico['tipo_stock'] = 'retazo';
                $areaTablero = ($unico['largo_mm'] * $unico['ancho_mm']) / 1_000_000;
                $areaPiezas = 0.0;
                foreach ($unico['piezas'] as $p) {
                    $areaPiezas += ($p['largo_mm'] * $p['ancho_mm']) / 1_000_000;
                }
                foreach ($unico['cortes'] as $c) {
                    $metros += $c['largo_mm'] / 1000;
                }
                $cortesTotal += count($unico['cortes']);
                $sobrantes = [];
                foreach ($unico['libres'] as $libre) {
                    $w = (int) round($libre['w']);
                    $h = (int) round($libre['h']);
                    if ($w >= 200 && $h >= 200) {
                        $sobrantes[] = [
                            'x_mm' => (int) round($libre['x']),
                            'y_mm' => (int) round($libre['y']),
                            'largo_mm' => $w,
                            'ancho_mm' => $h,
                            'area_m2' => round(($w * $h) / 1_000_000, 3),
                        ];
                    }
                }
                $unico['sobrantes'] = $sobrantes;
                foreach ($sobrantes as $s) {
                    $sobrantesTotal += $s['area_m2'];
                }
                $unico['desperdicio_pct'] = round($areaTablero > 0 ? max(0, (1 - $areaPiezas / $areaTablero) * 100) : 0, 1);
                $tableros[] = $unico;
                continue;
            }

            /** @var list<array{indice:int,material_sku:string,largo_mm:int,ancho_mm:int,piezas:list<array>,cortes:list<array>,libres:list<array>}> $abiertos */
            $abiertos = [];

            foreach ($piezas as $pieza) {
                if (
                    $pieza['largo_mm'] > $utilW || $pieza['ancho_mm'] > $utilH
                ) {
                    if ($pieza['largo_mm'] > $utilH || $pieza['ancho_mm'] > $utilW) {
                        throw new InvalidArgumentException(
                            "La pieza «{$pieza['etiqueta']}» ({$pieza['largo_mm']}×{$pieza['ancho_mm']} mm) no cabe en un tablero de {$largoTablero}×{$anchoTablero} mm."
                        );
                    }
                }

                $colocada = false;
                foreach ($abiertos as &$tablero) {
                    $hueco = self::buscarHueco($tablero, $pieza, $kerf);
                    if ($hueco === null) {
                        continue;
                    }
                    self::colocar($tablero, $pieza, $hueco, $kerf);
                    $colocada = true;
                    break;
                }
                unset($tablero);

                if (!$colocada) {
                    $indice++;
                    $tablero = [
                        'indice' => $indice,
                        'material_sku' => $sku,
                        'largo_mm' => $largoTablero,
                        'ancho_mm' => $anchoTablero,
                        'piezas' => [],
                        'cortes' => [],
                        'libres' => [[
                            'x' => $orilla,
                            'y' => $orilla,
                            'w' => $utilW,
                            'h' => $utilH,
                        ]],
                    ];
                    $hueco = self::buscarHueco($tablero, $pieza, $kerf);
                    if ($hueco === null) {
                        throw new InvalidArgumentException(
                            "La pieza «{$pieza['etiqueta']}» no cabe en un tablero nuevo."
                        );
                    }
                    self::colocar($tablero, $pieza, $hueco, $kerf);
                    $abiertos[] = $tablero;
                }
            }

            foreach ($abiertos as $tablero) {
                $areaTablero = ($tablero['largo_mm'] * $tablero['ancho_mm']) / 1_000_000;
                $areaPiezas = 0.0;
                foreach ($tablero['piezas'] as $p) {
                    $areaPiezas += ($p['largo_mm'] * $p['ancho_mm']) / 1_000_000;
                }
                foreach ($tablero['cortes'] as $c) {
                    $metros += $c['largo_mm'] / 1000;
                }
                $cortesTotal += count($tablero['cortes']);

                $sobrantes = [];
                foreach ($tablero['libres'] as $libre) {
                    $w = (int) round($libre['w']);
                    $h = (int) round($libre['h']);
                    if ($w >= 200 && $h >= 200) {
                        $sobrantes[] = [
                            'x_mm' => (int) round($libre['x']),
                            'y_mm' => (int) round($libre['y']),
                            'largo_mm' => $w,
                            'ancho_mm' => $h,
                            'area_m2' => round(($w * $h) / 1_000_000, 3),
                        ];
                    }
                }
                $tablero['sobrantes'] = $sobrantes;
                foreach ($sobrantes as $s) {
                    $sobrantesTotal += $s['area_m2'];
                }

                $tablero['desperdicio_pct'] = round(
                    $areaTablero > 0 ? max(0, (1 - $areaPiezas / $areaTablero) * 100) : 0,
                    1
                );
                $tableros[] = $tablero;
            }
        }

        $areaTableros = 0.0;
        $areaPiezas = 0.0;
        foreach ($tableros as $t) {
            $areaTableros += ($t['largo_mm'] * $t['ancho_mm']) / 1_000_000;
            foreach ($t['piezas'] as $p) {
                $areaPiezas += ($p['largo_mm'] * $p['ancho_mm']) / 1_000_000;
            }
        }

        return [
            'tableros' => $tableros,
            'resumen' => [
                'tableros' => count($tableros),
                'piezas' => array_sum(array_map(static fn (array $t): int => count($t['piezas']), $tableros)),
                'area_piezas_m2' => round($areaPiezas, 3),
                'area_tableros_m2' => round($areaTableros, 3),
                'desperdicio_pct' => round(
                    $areaTableros > 0 ? max(0, (1 - $areaPiezas / $areaTableros) * 100) : 0,
                    1
                ),
                'metros_corte' => round($metros, 2),
                'cortes' => $cortesTotal,
                'sobrantes_m2' => round($sobrantesTotal, 3),
                'kerf_mm' => $kerf,
                'orilla_mm' => $orilla,
                'algoritmo' => 'guillotine-2stage-v1',
            ],
        ];
    }

    /**
     * Formatos de retazo derivados de la hoja completa, del más pequeño al mayor.
     * @return list<array{largo_mm:int,ancho_mm:int}>
     */
    private static function formatos(int $largo, int $ancho, int $orilla): array
    {
        $candidatos = [
            [(int) floor($largo / 8), (int) floor($ancho / 4)],
            [(int) floor($largo / 4), (int) floor($ancho / 4)],
            [(int) floor($largo / 8), (int) floor($ancho / 2)],
            [(int) floor($largo / 4), (int) floor($ancho / 2)],
            [(int) floor($largo / 2), (int) floor($ancho / 4)],
            [(int) floor($largo / 2), (int) floor($ancho / 2)],
            [(int) floor($largo / 2), $ancho],
            [$largo, (int) floor($ancho / 2)],
            [$largo, $ancho],
        ];
        $salida = [];
        foreach ($candidatos as [$w, $h]) {
            if ($w < 220 || $h < 220) {
                continue;
            }
            if ($w > $largo || $h > $ancho) {
                continue;
            }
            if ($w - 2 * $orilla < 100 || $h - 2 * $orilla < 100) {
                continue;
            }
            $clave = $w . 'x' . $h;
            $salida[$clave] = ['largo_mm' => $w, 'ancho_mm' => $h];
        }
        $salida = array_values($salida);
        usort($salida, static fn (array $a, array $b): int => ($a['largo_mm'] * $a['ancho_mm']) <=> ($b['largo_mm'] * $b['ancho_mm']));
        return $salida;
    }

    /**
     * Intenta acomodar todas las piezas en un solo tablero de algún formato.
     * @param list<array<string,mixed>> $piezas
     * @return array<string,mixed>|null
     */
    private static function intentarUnTablero(array $piezas, string $sku, int $largo, int $ancho, float $kerf, int $orilla): ?array
    {
        foreach (self::formatos($largo, $ancho, $orilla) as $formato) {
            $w = $formato['largo_mm'];
            $h = $formato['ancho_mm'];
            $utilW = $w - 2 * $orilla;
            $utilH = $h - 2 * $orilla;
            $tablero = [
                'indice' => 0,
                'material_sku' => $sku,
                'largo_mm' => $w,
                'ancho_mm' => $h,
                'piezas' => [],
                'cortes' => [],
                'libres' => [[
                    'x' => $orilla,
                    'y' => $orilla,
                    'w' => $utilW,
                    'h' => $utilH,
                ]],
            ];
            $colocada = true;
            foreach ($piezas as $pieza) {
                $hueco = self::buscarHueco($tablero, $pieza, $kerf);
                if ($hueco === null) {
                    $colocada = false;
                    break;
                }
                self::colocar($tablero, $pieza, $hueco, $kerf);
            }
            if ($colocada) {
                return $tablero;
            }
        }
        return null;
    }

    /** @param array<string,mixed> $tablero */
    private static function buscarHueco(array $tablero, array $pieza, float $kerf): ?array
    {
        $mejor = null;
        foreach ($tablero['libres'] as $indice => $rect) {
            foreach (self::orientaciones($pieza) as [$w, $h, $rotada]) {
                if ($w <= $rect['w'] && $h <= $rect['h']) {
                    $sobra = $rect['w'] * $rect['h'] - $w * $h;
                    if ($mejor === null || $sobra < $mejor['sobra']) {
                        $mejor = [
                            'libre' => $indice,
                            'w' => $w,
                            'h' => $h,
                            'rotada' => $rotada,
                            'sobra' => $sobra,
                        ];
                    }
                }
            }
        }
        return $mejor;
    }

    /**
     * @return list<array{0:int,1:int,2:bool}>
     */
    private static function orientaciones(array $pieza): array
    {
        $largo = (int) $pieza['largo_mm'];
        $ancho = (int) $pieza['ancho_mm'];

        return match ($pieza['veta']) {
            'largo' => [[$largo, $ancho, false]],
            'ancho' => [[$ancho, $largo, true]],
            default => $largo === $ancho
                ? [[$largo, $ancho, false]]
                : [[$largo, $ancho, false], [$ancho, $largo, true]],
        };
    }

    /** @param array<string,mixed> $tablero */
    private static function colocar(array &$tablero, array $pieza, array $hueco, float $kerf): void
    {
        $rect = $tablero['libres'][$hueco['libre']];
        array_splice($tablero['libres'], $hueco['libre'], 1);

        $w = (int) $hueco['w'];
        $h = (int) $hueco['h'];
        $x = (int) $rect['x'];
        $y = (int) $rect['y'];

        $tablero['piezas'][] = [
            'id' => $pieza['id'],
            'etiqueta' => $pieza['etiqueta'],
            'rol' => $pieza['rol'],
            'x_mm' => $x,
            'y_mm' => $y,
            'largo_mm' => $w,
            'ancho_mm' => $h,
            'rotada' => $hueco['rotada'],
        ];

        $sobraW = $rect['w'] - $w - $kerf;
        $sobraH = $rect['h'] - $h - $kerf;

        $nuevos = [];
        $cortes = [];

        if ($sobraW > 0 && $sobraH > 0) {
            $areaA = max($sobraW * $rect['h'], $w * $sobraH);
            $areaB = max($rect['w'] * $sobraH, $sobraW * $h);

            if ($areaA >= $areaB) {
                $nuevos[] = ['x' => $x + $w + $kerf, 'y' => $y, 'w' => $sobraW, 'h' => $rect['h']];
                $nuevos[] = ['x' => $x, 'y' => $y + $h + $kerf, 'w' => $w, 'h' => $sobraH];
                $cortes[] = ['tipo' => 'vertical', 'posicion_mm' => $x + $w + $kerf / 2, 'largo_mm' => $rect['h']];
                $cortes[] = ['tipo' => 'horizontal', 'posicion_mm' => $y + $h + $kerf / 2, 'largo_mm' => $w];
            } else {
                $nuevos[] = ['x' => $x, 'y' => $y + $h + $kerf, 'w' => $rect['w'], 'h' => $sobraH];
                $nuevos[] = ['x' => $x + $w + $kerf, 'y' => $y, 'w' => $sobraW, 'h' => $h];
                $cortes[] = ['tipo' => 'horizontal', 'posicion_mm' => $y + $h + $kerf / 2, 'largo_mm' => $rect['w']];
                $cortes[] = ['tipo' => 'vertical', 'posicion_mm' => $x + $w + $kerf / 2, 'largo_mm' => $h];
            }
        } elseif ($sobraW > 0) {
            $nuevos[] = ['x' => $x + $w + $kerf, 'y' => $y, 'w' => $sobraW, 'h' => $rect['h']];
            $cortes[] = ['tipo' => 'vertical', 'posicion_mm' => $x + $w + $kerf / 2, 'largo_mm' => $rect['h']];
        } elseif ($sobraH > 0) {
            $nuevos[] = ['x' => $x, 'y' => $y + $h + $kerf, 'w' => $rect['w'], 'h' => $sobraH];
            $cortes[] = ['tipo' => 'horizontal', 'posicion_mm' => $y + $h + $kerf / 2, 'largo_mm' => $rect['w']];
        }

        foreach ($nuevos as $n) {
            if ($n['w'] > 20 && $n['h'] > 20) {
                $tablero['libres'][] = $n;
            }
        }

        foreach ($cortes as $corte) {
            $corte['orden'] = count($tablero['cortes']) + 1;
            $corte['posicion_mm'] = (int) round($corte['posicion_mm']);
            $corte['guia_mm'] = $corte['posicion_mm'];
            $corte['largo_mm'] = (int) round($corte['largo_mm']);
            $tablero['cortes'][] = $corte;
        }
    }
}
