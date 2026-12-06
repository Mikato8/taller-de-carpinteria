<?php

declare(strict_types=1);

namespace App\Domain\Costos;

use App\Domain\Catalogo;

/**
 * Costo directo, precio sugerido y utilidad, en MXN.
 * Regla: el margen es sobre el precio, no sobre el costo.
 */
final class Calculadora
{
    /**
     * @param list<array<string,mixed>> $paneles
     * @param array{tableros:list<array>,resumen:array} $plan
     */
    public static function calcular(array $spec, array $paneles, array $plan): array
    {
        $materiales = Catalogo::materiales();
        $herrajes = Catalogo::herrajes();

        $material = 0.0;
        foreach ($plan['tableros'] as $tablero) {
            $mat = $materiales[$tablero['material_sku']] ?? null;
            $precioM2 = (float) ($mat['precio_m2_mxn'] ?? 0.0);
            $area = ($tablero['largo_mm'] * $tablero['ancho_mm']) / 1_000_000;
            $material += $area * $precioM2;
        }

        $cantoMetros = 0.0;
        foreach ($paneles as $p) {
            $cantoMetros += ((int) $p['cantos_mm'] * (int) $p['cantidad']) / 1000;
        }
        $canto = $cantoMetros * Catalogo::precioCanto();

        $par = $spec['parametros'];
        $puertas = (int) $par['puertas'];
        $cajones = (int) $par['cajones'];
        $modulos = (int) $par['modulos'];
        $entrepanos = (int) $par['entrepanos'];
        $alto = (int) $spec['espacio']['alto_mm'];

        if (in_array(($spec['tipo'] ?? 'closet'), ['plantilla', 'plano'], true)) {
            if (($spec['tipo'] ?? 'closet') === 'plantilla') {
                $definicion = \App\Domain\Plantillas\Catalogo::definicion((string) ($spec['plantilla_clave'] ?? ''));
                $conteo = is_array($definicion['herrajes'] ?? null) ? $definicion['herrajes'] : [];
            } else {
                $conteo = is_array($spec['plan_herrajes'] ?? null) ? $spec['plan_herrajes'] : [];
            }
        } else {
            // Bisagras: 2 por puerta estándar; 3 si la puerta pasa de 900 mm.
            $altoPuerta = max(1, $alto - (int) $par['zocalo_mm'] - 4);
            $conteo = [
                'bisagra-35' => $puertas * ($altoPuerta > 900 ? 3 : 2),
            ];
            $conteo['corredera-450'] = $cajones;
            $conteo['minifix-15'] = 8 + 4 * max(0, $modulos - 1);
            $conteo['tarugo-8x30'] = (int) $conteo['minifix-15'];
            $conteo['jalador-128'] = $puertas + $cajones;
            $conteo['soporte-entrepano'] = $modulos * $entrepanos * 4;
            $conteo['anclaje-muro'] = $alto > 1200 ? 2 : 0;
            $conteo['barra-colgar'] = ($spec['tipo'] ?? 'closet') === 'closet' ? 1 : 0;
            $conteo['tornillo-4x50'] = 24;
        }

        $herrajesMxn = 0.0;
        $detalleHerrajes = [];
        foreach ($conteo as $sku => $cantidad) {
            if ($cantidad <= 0) {
                continue;
            }
            $precio = (float) ($herrajes[$sku]['precio_mxn'] ?? 0.0);
            $subtotal = $precio * $cantidad;
            $herrajesMxn += $subtotal;
            $detalleHerrajes[] = [
                'sku' => $sku,
                'nombre' => (string) ($herrajes[$sku]['nombre'] ?? $sku),
                'cantidad' => $cantidad,
                'precio_mxn' => round($precio, 2),
                'subtotal_mxn' => round($subtotal, 2),
            ];
        }

        $piezasTotales = 0;
        foreach ($paneles as $p) {
            $piezasTotales += (int) $p['cantidad'];
        }
        $horas = round(0.35 * $piezasTotales + 0.6 * $puertas + 1.2 * $cajones + 2.0, 1);
        $tarifa = (float) $spec['costos']['tarifa_hora'];
        $manoObra = $horas * $tarifa;

        $consumibles = $material * 0.04;
        $instalacion = (float) $spec['costos']['instalacion_mxn'];
        $traslado = (float) $spec['costos']['traslado_mxn'];

        $directo = $material + $canto + $herrajesMxn + $manoObra + $consumibles + $instalacion + $traslado;

        $margen = (float) $spec['costos']['margen'];
        $precio = $margen < 1 ? $directo / (1 - $margen) : $directo;
        $ivaPct = (float) $spec['costos']['iva_pct'];
        $iva = $precio * ($ivaPct / 100);
        $conIva = $precio + $iva;

        $redondeado = round($precio / 50) * 50;
        $redondeadoConIva = round($redondeado * (1 + $ivaPct / 100));

        return [
            'moneda' => 'MXN',
            'partidas' => [
                ['clave' => 'material', 'concepto' => 'Tableros (incluye merma del corte)', 'mxn' => round($material, 2)],
                ['clave' => 'canto', 'concepto' => 'Canto (' . round($cantoMetros, 1) . ' m)', 'mxn' => round($canto, 2)],
                ['clave' => 'herrajes', 'concepto' => 'Herrajes y fijaciones', 'mxn' => round($herrajesMxn, 2)],
                ['clave' => 'mano_obra', 'concepto' => 'Mano de obra (' . $horas . ' h × $' . number_format($tarifa, 0) . ')', 'mxn' => round($manoObra, 2)],
                ['clave' => 'consumibles', 'concepto' => 'Consumibles (4 % del material)', 'mxn' => round($consumibles, 2)],
                ['clave' => 'instalacion', 'concepto' => 'Instalación', 'mxn' => round($instalacion, 2)],
                ['clave' => 'traslado', 'concepto' => 'Traslado', 'mxn' => round($traslado, 2)],
            ],
            'detalle_herrajes' => $detalleHerrajes,
            'material_mxn' => round($material, 2),
            'canto_mxn' => round($canto, 2),
            'herrajes_mxn' => round($herrajesMxn, 2),
            'mano_obra_horas' => $horas,
            'mano_obra_mxn' => round($manoObra, 2),
            'consumibles_mxn' => round($consumibles, 2),
            'instalacion_mxn' => round($instalacion, 2),
            'traslado_mxn' => round($traslado, 2),
            'costo_directo_mxn' => round($directo, 2),
            'margen_pct' => round($margen * 100, 2),
            'precio_sin_iva_mxn' => round($precio, 2),
            'iva_pct' => $ivaPct,
            'precio_con_iva_mxn' => round($conIva, 2),
            'precio_redondeado_mxn' => round($redondeado, 2),
            'precio_redondeado_con_iva_mxn' => round($redondeadoConIva, 2),
            'utilidad_mxn' => round($precio - $directo, 2),
            'supuestos' => [
                'precios' => 'Catálogo de referencia con fecha; confirmar con proveedor.',
                'mano_obra' => 'Tiempo estimado por pieza; ±25 %.',
                'merma' => 'La merma ya está incluida en los tableros comprados.',
            ],
        ];
    }
}
