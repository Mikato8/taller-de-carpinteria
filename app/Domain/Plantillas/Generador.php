<?php

declare(strict_types=1);

namespace App\Domain\Plantillas;

use InvalidArgumentException;

final class Generador
{
    /**
     * Convierte la lista de piezas de una plantilla en paneles del motor.
     *
     * @param array<string,mixed> $spec
     * @param array<string,array> $materiales
     * @return list<array<string,mixed>>
     */
    public static function generar(array $spec, array $materiales): array
    {
        $definicion = Catalogo::definicion((string) ($spec['plantilla_clave'] ?? ''));
        if ($definicion === null) {
            throw new InvalidArgumentException('La plantilla seleccionada no existe.');
        }

        $cuerpo = (string) ($spec['materiales']['cuerpo'] ?? '');
        $fondo = (string) ($spec['materiales']['fondo'] ?? '');
        if (!isset($materiales[$cuerpo])) {
            throw new InvalidArgumentException('El material del cuerpo no está en el catálogo.');
        }

        $paneles = [];
        $indice = 1;
        foreach ($definicion['piezas'] as $pieza) {
            $sku = (($pieza['material_rol'] ?? 'cuerpo') === 'fondo' && isset($materiales[$fondo]))
                ? $fondo
                : $cuerpo;
            $largo = (int) $pieza['largo_mm'];
            $ancho = (int) $pieza['ancho_mm'];
            $espesor = (int) $pieza['espesor_mm'];
            $paneles[] = [
                'id' => sprintf('t%02d', $indice++),
                'etiqueta' => (string) $pieza['etiqueta'],
                'rol' => (string) ($pieza['rol'] ?? 'estructura'),
                'material_sku' => $sku,
                'largo_mm' => $largo,
                'ancho_mm' => $ancho,
                'espesor_mm' => $espesor,
                'cantidad' => max(1, (int) $pieza['cantidad']),
                'veta' => 'largo',
                'cantos_mm' => max(0, (int) ($pieza['cantos_mm'] ?? 0)),
                'notas' => 'Plantilla ' . $definicion['fuente'] . ' · página ' . (int) $definicion['pagina_fuente'],
                'dim' => ['dx' => $largo, 'dy' => $espesor, 'dz' => $ancho],
                'posiciones' => [],
            ];
        }

        return $paneles;
    }
}
