<?php

declare(strict_types=1);

namespace App\Domain\Kernel;

use InvalidArgumentException;

/**
 * Plantilla paramétrica de clóset.
 * Modelo de cajas ortogonales: cada panel es una pieza que se corta y se canta.
 * Todas las medidas en milímetros enteros.
 */
final class Closet
{
    /**
     * @param array<string, array> $materiales catálogo indexado por SKU
     * @return list<array<string, mixed>>
     */
    public static function generar(array $spec, array $materiales): array
    {
        $cuerpo = $materiales[$spec['materiales']['cuerpo']] ?? null;
        if ($cuerpo === null) {
            throw new InvalidArgumentException('El material del cuerpo no está en el catálogo.');
        }
        if (($cuerpo['categoria'] ?? '') === 'canto') {
            throw new InvalidArgumentException('El cuerpo no puede ser un canto.');
        }

        $fondoMat = $materiales[$spec['materiales']['fondo']] ?? $cuerpo;
        $e = (int) ($cuerpo['espesor_mm'] ?? 18);
        $ef = (int) ($fondoMat['espesor_mm'] ?? 5);

        $ancho = (int) $spec['espacio']['ancho_mm'];
        $alto = (int) $spec['espacio']['alto_mm'];
        $fondo = (int) $spec['espacio']['fondo_mm'];
        $par = $spec['parametros'];
        $modulos = (int) $par['modulos'];
        $puertas = (int) $par['puertas'];
        $entrepanos = (int) $par['entrepanos'];
        $cajones = (int) $par['cajones'];
        $zocalo = (int) $par['zocalo_mm'];
        $holgura = (int) $par['holgura_mm'];

        $W = $ancho - 2 * $holgura;
        $cuerpoH = $alto - $zocalo;
        $innerW = $W - 2 * $e;

        if ($innerW < 200) {
            throw new InvalidArgumentException('El mueble es demasiado angosto para el espesor del tablero.');
        }
        if ($cuerpoH < 300) {
            throw new InvalidArgumentException('El alto útil es demasiado bajo: revisa el zócalo.');
        }

        $clear = intdiv($innerW - ($modulos - 1) * $e, $modulos);
        if ($clear < 150) {
            throw new InvalidArgumentException('Hay demasiados módulos para el ancho disponible: cada módulo quedaría con menos de 150 mm.');
        }

        // Las puertas son sobrepuestas: el cuerpo se retranquea para que quepan en el fondo del espacio.
        $D = max(250, $fondo - ($puertas > 0 ? 25 : 10));
        $fondoUtil = $D - 20;
        $altoUtil = $cuerpoH - 2 * $e;

        $paneles = [];
        $i = 1;
        $add = static function (
            string $etiqueta,
            string $rol,
            string $sku,
            int $largo,
            int $anchoP,
            int $espesor,
            int $cantidad,
            string $veta,
            int $cantos,
            string $nota = ''
        ) use (&$paneles, &$i): void {
            if ($largo < 1 || $anchoP < 1 || $cantidad < 1) {
                return;
            }
            $paneles[] = [
                'id' => sprintf('p%02d', $i++),
                'etiqueta' => $etiqueta,
                'rol' => $rol,
                'material_sku' => $sku,
                'largo_mm' => $largo,
                'ancho_mm' => $anchoP,
                'espesor_mm' => $espesor,
                'cantidad' => $cantidad,
                'veta' => $veta,
                'cantos_mm' => $cantos,
                'notas' => $nota,
            ];
        };

        $skuCuerpo = (string) $cuerpo['sku'];
        $skuFondo = (string) ($fondoMat['sku'] ?? $skuCuerpo);

        // Cuerpo
        $add('costado_izquierdo', 'estructura', $skuCuerpo, $cuerpoH, $D, $e, 1, 'largo', $cuerpoH, 'Canto visto al frente.');
        $add('costado_derecho', 'estructura', $skuCuerpo, $cuerpoH, $D, $e, 1, 'largo', $cuerpoH, 'Canto visto al frente.');
        $add('base', 'estructura', $skuCuerpo, $innerW, $D, $e, 1, 'largo', $innerW, 'Une los dos costados por abajo.');
        $add('techo', 'estructura', $skuCuerpo, $innerW, $D, $e, 1, 'largo', $innerW, 'Une los dos costados por arriba.');

        if ($zocalo > 0) {
            $add('zocalo', 'estructura', $skuCuerpo, $innerW, $zocalo, $e, 1, 'largo', $innerW, 'Retranqueado 50 mm del frente.');
        }

        // El fondo se parte en tiras que quepan en un tablero de 1220 mm.
        $tiras = max(1, (int) ceil($innerW / 1100));
        $anchoTira = (int) ceil($innerW / $tiras);
        $restante = $innerW;
        for ($t = 1; $t <= $tiras; $t++) {
            $w = $t === $tiras ? $restante : $anchoTira;
            $add(
                'fondo_' . $t,
                'fondo',
                $skuFondo,
                $altoUtil,
                $w,
                $ef,
                1,
                'largo',
                0,
                'Tira de fondo clavada al reverso.'
            );
            $restante -= $w;
        }

        if ($modulos > 1) {
            $add('divisores', 'estructura', $skuCuerpo, $altoUtil, $fondoUtil, $e, $modulos - 1, 'largo', $altoUtil, 'Retranqueados 20 mm del frente.');
        }

        if ($entrepanos > 0) {
            $add(
                'entrepanos',
                'entrepano',
                $skuCuerpo,
                $clear,
                max(100, $fondoUtil - 20),
                $e,
                $modulos * $entrepanos,
                'largo',
                $clear,
                'Claro libre entre divisores: ' . $clear . ' mm.'
            );
        }

        if ($puertas > 0) {
            $anchoPuerta = intdiv($W - ($puertas + 1) * 3, $puertas);
            if ($anchoPuerta < 200) {
                throw new InvalidArgumentException('Las puertas quedarían más angostas que 200 mm.');
            }
            $altoPuerta = $cuerpoH - 4;
            $add(
                'puertas',
                'puerta',
                $skuCuerpo,
                $altoPuerta,
                $anchoPuerta,
                $e,
                $puertas,
                'largo',
                2 * ($altoPuerta + $anchoPuerta),
                'Barreno de bisagra 35 mm a 100 mm de los extremos.'
            );
        }

        if ($cajones > 0) {
            $anchoCaja = $clear - 2 * $e;
            if ($anchoCaja < 120) {
                throw new InvalidArgumentException('El cajón quedaría demasiado angosto.');
            }
            $largoCaja = max(200, $D - 80);
            $altoFrente = 180;
            $altoCaja = 150;

            $add('cajon_frente', 'cajon', $skuCuerpo, $clear, $altoFrente, $e, $cajones, 'largo', 2 * ($clear + $altoFrente), 'Frente sobrepuesto en el módulo 1.');
            $add('cajon_laterales', 'cajon', $skuCuerpo, $largoCaja, $altoCaja, $e, 2 * $cajones, 'largo', $largoCaja, 'Caja del cajón.');
            $add('cajon_frente_trasero', 'cajon', $skuCuerpo, $anchoCaja, $altoCaja, $e, 2 * $cajones, 'largo', $anchoCaja, 'Caja del cajón.');
            $add('cajon_fondo', 'cajon', $skuFondo, $anchoCaja, $largoCaja, $ef, $cajones, 'ninguna', 0, 'Fondo del cajón.');
        }

        return $paneles;
    }
}
