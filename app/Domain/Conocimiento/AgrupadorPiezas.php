<?php

declare(strict_types=1);

namespace App\Domain\Conocimiento;

final class AgrupadorPiezas
{
    private const STOPWORDS = [
        'cantidad', 'nombre', 'largo', 'ancho', 'espesor', 'medidas', 'medida', 'manual',
        'plano', 'planos', 'proyecto', 'lista', 'material', 'materiales', 'tornillo', 'tornillos',
        'tuerca', 'tuercas', 'clavo', 'clavos', 'pieza', 'piezas', 'despiece', 'tablero',
        'pliego', 'figura', 'tabla', 'página', 'pagina', 'capítulo', 'capitulo', 'grupo', 'grupos', 'detalle',
    ];

    /**
     * Detecta filas tipo: cantidad + nombre + largo + ancho + espesor.
     * Son candidatas: la cantidad y la asociación pueden necesitar revisión.
     *
     * @return list<array{nombre:string,cantidad:int,largo_mm:int,ancho_mm:int,espesor_mm:int,confianza:float,contexto:string,offset:int}>
     */
    public static function extraer(string $texto): array
    {
        if ($texto === '') {
            return [];
        }

        $patron = '/(?<![\d.,])(\d{1,3})\s+([A-Za-zÁÉÍÓÚÜÑáéíóúüñ][A-Za-zÁÉÍÓÚÜÑáéíóúüñ\s\-]{2,55}?)\s+(\d{1,4}(?:[.,]\d{1,3})?)\s+(\d{1,4}(?:[.,]\d{1,3})?)\s+(\d{1,4}(?:[.,]\d{1,3})?)(?=\s|$)/u';
        if (preg_match_all($patron, $texto, $coincidencias, PREG_OFFSET_CAPTURE) < 1) {
            return [];
        }

        $unidad = 'cm';
        if (preg_match('/\b(mm|cm|pulgadas?|inches?)\b/iu', $texto, $unidadDetectada, PREG_OFFSET_CAPTURE) === 1) {
            $unidad = mb_strtolower($unidadDetectada[1][0]);
            $unidad = match (true) {
                str_starts_with($unidad, 'pulg'), str_starts_with($unidad, 'inch') => 'in',
                $unidad === 'mm' => 'mm',
                default => 'cm',
            };
        }
        $factor = match ($unidad) {
            'mm' => 1.0,
            'in' => 25.4,
            default => 10.0,
        };

        $salida = [];
        $vistos = [];
        foreach ($coincidencias[0] as $i => $completa) {
            $nombre = trim(preg_replace('/\s+/u', ' ', (string) $coincidencias[2][$i][0]) ?? '');
            if ($nombre === '' || mb_strlen($nombre) > 60) {
                continue;
            }
            $minus = mb_strtolower($nombre);
            $malo = false;
            foreach (self::STOPWORDS as $palabra) {
                if (mb_strpos($minus, $palabra) !== false) {
                    $malo = true;
                    break;
                }
            }
            $primera = explode(' ', $minus)[0] ?? '';
            if ($malo || mb_strlen($primera) < 2 || preg_match('/\d/', $nombre) === 1) {
                continue;
            }

            $numeros = [];
            foreach ([3, 4, 5] as $campo) {
                $valor = str_replace(',', '.', (string) $coincidencias[$campo][$i][0]);
                $numeros[] = (float) $valor;
            }
            // Si no hay unidad explícita y los números son grandes, probablemente ya están en mm.
            if ($unidad === 'cm' && max($numeros) > 300) {
                $factor = 1.0;
            }
            $largo = (int) round($numeros[0] * $factor);
            $ancho = (int) round($numeros[1] * $factor);
            $espesor = (int) round($numeros[2] * $factor);
            if ($largo < 20 || $largo > 3000 || $ancho < 10 || $ancho > 1500 || $espesor < 1 || $espesor > 100) {
                continue;
            }
            $cantidad = max(1, min(100, (int) $coincidencias[1][$i][0]));
            $clave = $minus . '|' . $largo . '|' . $ancho . '|' . $espesor;
            if (isset($vistos[$clave])) {
                continue;
            }
            $vistos[$clave] = true;
            $offset = (int) $completa[1];
            $contexto = preg_replace('/\s+/u', ' ', mb_strcut($texto, max(0, $offset - 70), 220, 'UTF-8')) ?? '';

            $salida[] = [
                'nombre' => mb_substr($nombre, 0, 80),
                'cantidad' => $cantidad,
                'largo_mm' => $largo,
                'ancho_mm' => $ancho,
                'espesor_mm' => $espesor,
                'confianza' => $cantidad === 1 ? 0.55 : 0.7,
                'contexto' => mb_substr($contexto, 0, 400),
                'offset' => $offset,
            ];
            if (count($salida) >= 25) {
                break;
            }
        }
        return $salida;
    }
}
