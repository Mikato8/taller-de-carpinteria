<?php

declare(strict_types=1);

namespace App\Domain\Reglas;

use App\Domain\Catalogo;

/**
 * Motor de reglas determinista. Los avisos citan criterios y normas,
 * pero NUNCA afirman cumplimiento.
 */
final class Evaluador
{
    /**
     * @param list<array<string,mixed>> $paneles
     * @param array{tableros:list<array>,resumen:array} $plan
     * @return list<array<string,mixed>>
     */
    public static function evaluar(array $spec, array $paneles, array $plan, array $costos): array
    {
        $avisos = [];
        $alto = (int) $spec['espacio']['alto_mm'];
        $fondo = (int) $spec['espacio']['fondo_mm'];
        $ancho = (int) $spec['espacio']['ancho_mm'];
        $cuerpo = Catalogo::material((string) $spec['materiales']['cuerpo']) ?? [];
        $categoria = (string) ($cuerpo['categoria'] ?? '');

        if ($alto > 1200 || ($fondo > 0 && $alto / $fondo > 3)) {
            $avisos[] = [
                'clave' => 'vuelco_mueble_alto',
                'severidad' => 'atencion',
                'titulo' => 'Riesgo de vuelco',
                'mensaje' => "Este mueble mide {$alto} mm de alto y {$fondo} mm de fondo. Los muebles altos pueden volcarse; ancla la parte superior a la pared.",
                'explicacion' => 'El criterio de estabilidad busca que el mueble no se voltee con un tirón o un empujón, sobre todo con cajones abiertos. No hay NOM mexicana vigente de estabilidad de muebles: se usa como referencia técnica internacional.',
                'referencia' => 'Criterio de estabilidad (ASTM F2057 / EN 14749, referencia internacional)',
                'url' => null,
                'accion' => 'Anclar a muro con 2 escuadras y taquete.',
            ];
        }

        $tableros = ['tablero_fibra', 'tablero_particulas', 'triplay', 'melamina'];
        if (in_array($categoria, $tableros, true) && !($cuerpo['declara_emision_formaldehido'] ?? false)) {
            $avisos[] = [
                'clave' => 'formaldehido_sin_declarar',
                'severidad' => 'atencion',
                'titulo' => 'Tablero sin declaración de emisión',
                'mensaje' => 'Este tablero no declara su emisión de formaldehído. Ventila el área y usa extracción y respirador al lijar o cortar.',
                'explicacion' => 'El proyecto PROY-NOM-203-SE-2020 propone límites de 0.18 ppm (partículas), 0.21 ppm (fibra mayor a 8 mm) y 0.22 ppm (fibra de 8 mm o menos). No es una norma vigente: pide al proveedor el dato y el método de ensayo.',
                'referencia' => 'PROY-NOM-203-SE-2020 (en proyecto)',
                'url' => 'https://dof.gob.mx/nota_detalle.php?codigo=5659169&fecha=26/07/2022',
                'accion' => 'Solicitar ficha de emisión; trabajar ventilado; respirador N95 o superior.',
            ];
        }

        $acabado = (string) $spec['acabado']['clave'];
        if (($spec['uso']['infantil'] ?? false) && preg_match('/barniz|laca|pintura/', $acabado) === 1) {
            $avisos[] = [
                'clave' => 'acabado_mueble_infantil',
                'severidad' => 'atencion',
                'titulo' => 'Acabado en mueble infantil',
                'mensaje' => 'Para un mueble infantil, verifica que el acabado no contenga plomo y aplica con ventilación y respirador.',
                'explicacion' => 'La NOM-003-SSA1-2006 regula el etiquetado y las advertencias de pinturas, barnices y lacas; la NOM-004-SSA1-2013 limita el uso de compuestos de plomo. Hay un proyecto (PROY-NOM-003-SSA1-2025) en consulta que fijaría un límite de plomo total.',
                'referencia' => 'NOM-003-SSA1-2006 · NOM-004-SSA1-2013',
                'url' => 'https://www.dof.gob.mx/nota_detalle.php?codigo=5055685&fecha=04/08/2008',
                'accion' => 'Pedir ficha del acabado; usar base agua; ventilar y usar guantes y respirador.',
            ];
        }

        $maxVano = match ($categoria) {
            'tablero_particulas' => 700,
            'melamina' => 750,
            'tablero_fibra' => 800,
            'triplay' => 900,
            'madera_solida' => 900,
            default => 800,
        };
        if ((int) ($cuerpo['espesor_mm'] ?? 18) <= 15) {
            $maxVano -= 100;
        }
        $claroMayor = 0;
        foreach ($paneles as $p) {
            if (($p['rol'] ?? '') === 'entrepano') {
                $claroMayor = max($claroMayor, (int) $p['largo_mm']);
            }
        }
        if ($claroMayor > $maxVano) {
            $avisos[] = [
                'clave' => 'vano_excedido',
                'severidad' => 'atencion',
                'titulo' => 'Entrepaño demasiado largo',
                'mensaje' => "El claro más grande es de {$claroMayor} mm; para este material se recomienda no pasar de {$maxVano} mm. Agrega un travesaño o un divisor.",
                'explicacion' => 'Un entrepaño largo se flexiona con el peso (libros, ropa, trastes). La referencia práctica es una flecha máxima de L/300; se calcula como viga, no con una tabla fija.',
                'referencia' => 'Criterio de flecha L/300 (cálculo de viga)',
                'url' => null,
                'accion' => 'Agregar travesaño central o reducir el claro.',
            ];
        }

        if ($alto > 1800) {
            $avisos[] = [
                'clave' => 'ergonomia_altura',
                'severidad' => 'info',
                'titulo' => 'Entrepaños fuera de alcance',
                'mensaje' => 'Los entrepaños arriba de 1800 mm quedan fuera del alcance cómodo de una persona de 1.70 m.',
                'explicacion' => 'Reserva esa altura para lo que se usa poco y ten un banco estable a la mano.',
                'referencia' => 'Ergonomía de uso (heurística configurable)',
                'url' => null,
                'accion' => 'Reservar la parte alta para uso ocasional.',
            ];
        }

        if (($spec['tipo'] ?? 'closet') === 'closet' && $fondo < 550) {
            $avisos[] = [
                'clave' => 'ergonomia_fondo_closet',
                'severidad' => 'info',
                'titulo' => 'Fondo justo para colgar',
                'mensaje' => 'Con menos de 550 mm de fondo, la ropa colgada queda apretada contra la puerta.',
                'explicacion' => 'Para clóset de ropa se recomiendan 600 mm de fondo; 550 mm es el mínimo para ganchos delgados.',
                'referencia' => 'Ergonomía de uso (heurística configurable)',
                'url' => null,
                'accion' => 'Ampliar el fondo o usar ganchos delgados.',
            ];
        }

        $puertas = (int) $spec['parametros']['puertas'];
        if ($puertas === 1 && $ancho > 900) {
            $avisos[] = [
                'clave' => 'puerta_unica_ancha',
                'severidad' => 'info',
                'titulo' => 'Puerta única muy ancha',
                'mensaje' => "Una puerta de {$ancho} mm es pesada y se vence con el uso. Considera dos puertas.",
                'explicacion' => 'Las bisagras de 35 mm están diseñadas para puertas de hasta ~600 mm de ancho; arriba de 900 mm conviene dividir.',
                'referencia' => 'Especificación típica de bisagra de 35 mm',
                'url' => null,
                'accion' => 'Dividir en dos puertas.',
            ];
        }

        $presupuesto = (float) $spec['costos']['presupuesto_mxn'];
        if ($presupuesto > 0 && $costos['precio_con_iva_mxn'] > $presupuesto) {
            $avisos[] = [
                'clave' => 'presupuesto_excedido',
                'severidad' => 'atencion',
                'titulo' => 'Presupuesto excedido',
                'mensaje' => 'El precio con IVA ($' . number_format((float) $costos['precio_con_iva_mxn'], 0) . ') supera tu presupuesto ($' . number_format($presupuesto, 0) . ').',
                'explicacion' => 'Puedes cambiar a un tablero más económico, reducir módulos o hacer el acabado tú mismo.',
                'referencia' => 'Cálculo de costos del proyecto',
                'url' => null,
                'accion' => 'Revisar material, herrajes o alcance.',
            ];
        }

        usort($avisos, static fn (array $a, array $b): int => ($a['severidad'] === 'atencion' ? 0 : 1) <=> ($b['severidad'] === 'atencion' ? 0 : 1));

        return $avisos;
    }
}
