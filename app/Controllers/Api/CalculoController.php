<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Domain\Ajustador;
use App\Domain\Catalogo;
use App\Domain\Corte\Guillotina;
use App\Domain\Costos\Calculadora;
use App\Domain\Ensamble\Generador as Ensamble;
use App\Domain\Exportacion\Svg;
use App\Domain\Kernel\Mueble;
use App\Domain\Metricas;
use App\Domain\Planos\Ensamble3D;
use App\Domain\Planos\Ubicador;
use App\Domain\Reglas\Evaluador;
use App\Domain\Spec;

final class CalculoController
{
    /**
     * Cálculo completo y sin estado: especificación entra, paquete de
     * fabricación sale. La persistencia llega en la Fase 2.
     */
    public static function calcular(array $entrada): array
    {
        $spec = Spec::normalizar($entrada);
        $materiales = Catalogo::materiales();

        $kerf = $entrada['corte']['kerf_mm'] ?? 3.2;
        $orilla = $entrada['corte']['orilla_mm'] ?? 10;
        if (!is_numeric($kerf) || (float) $kerf < 0 || (float) $kerf > 10) {
            throw new \InvalidArgumentException('El kerf debe estar entre 0 y 10 mm.');
        }
        if (!is_numeric($orilla) || (int) $orilla < 0 || (int) $orilla > 30) {
            throw new \InvalidArgumentException('La orilla debe estar entre 0 y 30 mm.');
        }

        $paneles = Mueble::generar($spec, $materiales);
        $paneles = Ubicador::asignar($paneles);
        $ensamble = ['paneles' => $paneles, 'aplicado' => false];
        if (($spec['tipo'] ?? '') === 'plantilla') {
            $ensamble = Ensamble3D::aplicar((string) ($spec['plantilla_clave'] ?? ''), $paneles);
            $paneles = $ensamble['paneles'];
        }
        $spec['ensamble_3d'] = $ensamble['aplicado'];
        $plan = Guillotina::optimizar($paneles, $materiales, [
            'kerf_mm' => (float) $kerf,
            'orilla_mm' => (int) $orilla,
        ]);
        $metricas = Metricas::calcular($paneles);
        $costos = Calculadora::calcular($spec, $paneles, $plan);
        $avisos = Evaluador::evaluar($spec, $paneles, $plan, $costos);
        $ensamble = Ensamble::generar($spec, $paneles);

        $planos = [
            'alzado' => Svg::alzado($spec, $paneles),
            'corte' => array_map(static fn (array $tablero): string => Svg::corte($tablero), $plan['tableros']),
        ];

        return [
            'spec' => $spec,
            'paneles' => $paneles,
            'metricas' => $metricas,
            'corte' => $plan,
            'costos' => $costos,
            'avisos' => $avisos,
            'ensamble' => $ensamble,
            'planos' => $planos,
        ];
    }

    public static function ajustar(array $entrada): array
    {
        $spec = $entrada['spec'] ?? null;
        if (!is_array($spec)) {
            throw new \InvalidArgumentException('Falta la especificación del diseño.');
        }
        $hueco = is_array($entrada['hueco'] ?? null) ? $entrada['hueco'] : [];
        $ancho = $hueco['ancho_mm'] ?? null;
        $alto = $hueco['alto_mm'] ?? null;
        if (!is_numeric($ancho) || !is_numeric($alto)) {
            throw new \InvalidArgumentException('Escribe el ancho y el alto del hueco.');
        }

        $base = Spec::normalizar($spec);
        $ajuste = Ajustador::alHueco($base, (int) round((float) $ancho), (int) round((float) $alto));
        $paquete = self::calcular($ajuste['spec']);
        $paquete['ajuste'] = $ajuste['notas'];

        return $paquete;
    }

    public static function catalogo(): array
    {
        $materiales = [];
        foreach (Catalogo::materiales() as $m) {
            $materiales[] = [
                'sku' => $m['sku'],
                'nombre' => $m['nombre'],
                'categoria' => $m['categoria'],
                'espesor_mm' => $m['espesor_mm'],
                'precio_m2_mxn' => $m['precio_m2_mxn'],
                'declara_emision_formaldehido' => (bool) $m['declara_emision_formaldehido'],
            ];
        }

        return [
            'materiales' => $materiales,
            'herrajes' => array_values(Catalogo::herrajes()),
        ];
    }
}
