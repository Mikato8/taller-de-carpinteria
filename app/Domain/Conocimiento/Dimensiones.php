<?php

declare(strict_types=1);

namespace App\Domain\Conocimiento;

final class Dimensiones
{
    /**
     * Extrae candidatos de medida de un texto.
     * No interpreta planos: solo detecta valor + unidad + contexto.
     *
     * @return list<array{valor_original:string,valor_mm:int,unidad:string,tipo:string,contexto:string,confianza:float,offset:int}>
     */
    public static function extraer(string $texto): array
    {
        if ($texto === '') {
            return [];
        }

        $patron = '/(?<![\d.,])(\d{1,5}(?:[.,]\d{1,3})?)\s*(mm|cm|m(?![2³a-záéíóú])|pulgadas?|pulg\.?|in|"|”)/iu';
        if (preg_match_all($patron, $texto, $coincidencias, PREG_OFFSET_CAPTURE) < 1) {
            return [];
        }

        $resultado = [];
        foreach ($coincidencias[0] as $indice => $completa) {
            $offset = (int) $completa[1];
            $numero = str_replace(' ', '', (string) $coincidencias[1][$indice][0]);
            $unidad = mb_strtolower(trim((string) $coincidencias[2][$indice][0]));

            if (str_contains($numero, ',') && str_contains($numero, '.')) {
                $numero = str_replace('.', '', $numero);
                $numero = str_replace(',', '.', $numero);
            } else {
                $numero = str_replace(',', '.', $numero);
            }
            $valor = (float) $numero;
            $factor = match (true) {
                $unidad === 'mm' => 1.0,
                $unidad === 'cm' => 10.0,
                $unidad === 'm' => 1000.0,
                default => 25.4,
            };
            $valorMm = (int) round($valor * $factor);
            if ($valorMm < 1 || $valorMm > 20000) {
                continue;
            }

            $contexto = preg_replace('/\s+/u', ' ', mb_strcut($texto, max(0, $offset - 90), 240, 'UTF-8')) ?? '';
            $antes = mb_strcut($texto, max(0, $offset - 70), min(70, $offset), 'UTF-8');
            $corte = max(
                mb_strrpos($antes, '.') ?: -1,
                mb_strrpos($antes, ';') ?: -1,
                mb_strrpos($antes, "\n") ?: -1
            );
            if ($corte >= 0) {
                $antes = mb_substr($antes, $corte + 1);
            }
            $antes = mb_strtolower($antes);
            $tipo = 'otro';
            $mejorPosicion = -1;
            foreach ([
                'espesor' => ['espesor', 'grosor'],
                'alto' => ['alto', 'altura'],
                'ancho' => ['ancho', 'anchura'],
                'fondo' => ['fondo', 'profundidad'],
                'largo' => ['largo', 'longitud'],
                'diametro' => ['diámetro', 'diametro'],
            ] as $candidato => $palabras) {
                foreach ($palabras as $palabra) {
                    $posicion = mb_strrpos($antes, $palabra);
                    if ($posicion !== false && $posicion > $mejorPosicion) {
                        $mejorPosicion = $posicion;
                        $tipo = $candidato;
                    }
                }
            }

            $resultado[] = [
                'valor_original' => $numero,
                'valor_mm' => $valorMm,
                'unidad' => $unidad,
                'tipo' => $tipo,
                'contexto' => mb_substr($contexto, 0, 500),
                'confianza' => $tipo !== 'otro' ? 0.9 : ($unidad === '"' || $unidad === '”' ? 0.65 : 0.8),
                'offset' => $offset,
            ];
            if (count($resultado) >= 40) {
                break;
            }
        }
        return $resultado;
    }
}
