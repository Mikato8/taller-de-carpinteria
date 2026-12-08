<?php

declare(strict_types=1);

namespace App\Domain\Planos;

use InvalidArgumentException;

final class PlanSpec
{
    /**
     * Convierte medidas extraídas en un borrador editable de plano.
     * No inventa un mueble completo: crea piezas base para que el usuario
     * las renombre, agrupe y ajuste en el editor.
     *
     * @param list<array<string,mixed>> $filas
     * @return array<string,mixed>
     */
    public static function desdeDimensiones(array $filas): array
    {
        if ($filas === []) {
            throw new InvalidArgumentException('Selecciona al menos una medida.');
        }
        if (count($filas) > 30) {
            throw new InvalidArgumentException('Selecciona como máximo 30 medidas por borrador.');
        }

        $fuentes = [];
        $piezas = [];
        $indice = 1;
        foreach ($filas as $fila) {
            $valor = (int) ($fila['valor_mm'] ?? 0);
            if ($valor < 1 || $valor > 20000) {
                continue;
            }
            $tipo = (string) ($fila['tipo'] ?? 'otro');
            $tipo = in_array($tipo, ['largo', 'ancho', 'alto', 'fondo', 'espesor', 'diametro', 'otro'], true) ? $tipo : 'otro';
            $fuente = (string) ($fila['fuente_nombre'] ?? 'Libro');
            $pagina = isset($fila['pagina']) ? (int) $fila['pagina'] : 0;
            $fuentes[$fuente . '|' . $pagina] = ['fuente' => $fuente, 'pagina' => $pagina];

            $etiqueta = 'Medida ' . $indice . ' · ' . $tipo . ' ' . $valor . ' mm';
            $espesorFormula = $tipo === 'espesor' ? ('round(' . $valor . ' * ajuste / 100)') : '18';
            $largoFormula = $tipo === 'espesor' ? '100' : ('round(' . $valor . ' * ajuste / 100)');
            $anchoFormula = $tipo === 'espesor' ? '100' : '100';
            $contexto = preg_replace('/\s+/u', ' ', (string) ($fila['contexto'] ?? '')) ?? '';

            $piezas[] = [
                'etiqueta' => $etiqueta,
                'cantidad' => '1',
                'largo' => $largoFormula,
                'ancho' => $anchoFormula,
                'espesor' => $espesorFormula,
                'material' => 'cuerpo',
                'cantos' => '0',
                'notas' => 'Candidato de ' . $fuente . ($pagina > 0 ? ' p. ' . $pagina : '') . ': ' . mb_substr($contexto, 0, 160),
            ];
            $indice++;
        }

        if ($piezas === []) {
            throw new InvalidArgumentException('Las medidas seleccionadas no tienen valores utilizables.');
        }

        $primeras = array_values($fuentes);
        $fuentePrincipal = $primeras[0]['fuente'] ?? 'Libro';
        $paginaPrincipal = (int) ($primeras[0]['pagina'] ?? 0);
        $sufijo = substr(hash('sha256', json_encode(array_column($filas, 'id'), JSON_THROW_ON_ERROR) . microtime(true)), 0, 8);
        $nombre = 'Borrador de medidas · ' . $fuentePrincipal . ($paginaPrincipal > 0 ? ' p. ' . $paginaPrincipal : '');

        return [
            'clave' => 'borrador-medidas-' . $sufijo,
            'nombre' => mb_substr($nombre, 0, 160),
            'categoria' => 'Borrador',
            'descripcion' => 'Borrador generado desde ' . count($piezas) . ' medidas extraídas de los libros. Ajusta nombres, cantidades, medidas y estructura antes de fabricar.',
            'advertencia' => 'Las medidas vienen de OCR y de fragmentos de libros; pueden estar incompletas o mal asociadas. Revisa cada pieza y confirma en el libro original antes de cortar.',
            'parametros' => [
                ['clave' => 'ajuste', 'etiqueta' => 'Ajuste de escala (%)', 'min' => 50, 'max' => 150, 'default' => 100, 'paso' => 5],
            ],
            'piezas' => $piezas,
            'pasos' => [
                ['titulo' => 'Revisar medidas', 'descripcion' => 'Confirma cada medida contra el libro y ajusta la escala si hace falta.', 'minutos' => 20],
                ['titulo' => 'Completar piezas', 'descripcion' => 'Renombra, agrupa y completa las piezas que falten para formar el mueble.', 'minutos' => 30],
                ['titulo' => 'Calcular y cortar', 'descripcion' => 'Revisa despiece, corte, costos y PDF antes de fabricar.', 'minutos' => 15],
            ],
            'herrajes' => [],
        ];
    }

    /**
     * Convierte piezas candidatas agrupadas en un borrador editable.
     *
     * @param list<array<string,mixed>> $filas
     * @return array<string,mixed>
     */
    public static function desdePiezas(array $filas): array
    {
        if ($filas === []) {
            throw new InvalidArgumentException('Selecciona al menos una pieza.');
        }
        if (count($filas) > 40) {
            throw new InvalidArgumentException('Selecciona como máximo 40 piezas por borrador.');
        }

        $piezas = [];
        $fuentes = [];
        foreach ($filas as $fila) {
            $nombre = trim((string) ($fila['nombre'] ?? 'Pieza'));
            $largo = (int) ($fila['largo_mm'] ?? 0);
            $ancho = (int) ($fila['ancho_mm'] ?? 0);
            $espesor = (int) ($fila['espesor_mm'] ?? 0);
            $cantidad = (int) ($fila['cantidad'] ?? 1);
            if ($nombre === '' || $largo < 1 || $ancho < 1 || $espesor < 1) {
                continue;
            }
            $fuente = (string) ($fila['fuente_nombre'] ?? 'Libro');
            $pagina = isset($fila['pagina']) ? (int) $fila['pagina'] : 0;
            $fuentes[$fuente . '|' . $pagina] = ['fuente' => $fuente, 'pagina' => $pagina];
            $piezas[] = [
                'etiqueta' => mb_substr($nombre, 0, 80),
                'cantidad' => (string) max(1, min(100, $cantidad)),
                'largo' => 'round(' . $largo . ' * ajuste / 100)',
                'ancho' => 'round(' . $ancho . ' * ajuste / 100)',
                'espesor' => 'round(' . $espesor . ' * ajuste / 100)',
                'material' => 'cuerpo',
                'cantos' => '0',
                'notas' => 'Candidata de ' . $fuente . ($pagina > 0 ? ' p. ' . $pagina : '') . '. Revisa cantidad y medidas.',
            ];
        }
        if ($piezas === []) {
            throw new InvalidArgumentException('Las piezas seleccionadas no tienen medidas utilizables.');
        }

        $primera = array_values($fuentes)[0] ?? ['fuente' => 'Libro', 'pagina' => 0];
        $sufijo = substr(hash('sha256', json_encode(array_column($filas, 'id'), JSON_THROW_ON_ERROR) . microtime(true)), 0, 8);
        return [
            'clave' => 'borrador-piezas-' . $sufijo,
            'nombre' => mb_substr('Borrador de piezas · ' . $primera['fuente'] . ($primera['pagina'] > 0 ? ' p. ' . $primera['pagina'] : ''), 0, 160),
            'categoria' => 'Borrador',
            'descripcion' => 'Borrador con ' . count($piezas) . ' piezas candidatas agrupadas desde listas de libros. Revisa cantidades, completa el ensamble y ajusta la escala.',
            'advertencia' => 'Las piezas se detectaron con OCR y patrones de texto; la cantidad o la asociación pueden estar equivocadas. Verifica contra el libro antes de cortar.',
            'parametros' => [
                ['clave' => 'ajuste', 'etiqueta' => 'Ajuste de escala (%)', 'min' => 50, 'max' => 150, 'default' => 100, 'paso' => 5],
            ],
            'piezas' => $piezas,
            'pasos' => [
                ['titulo' => 'Revisar piezas', 'descripcion' => 'Confirma nombre, cantidad, largo, ancho y espesor de cada pieza.', 'minutos' => 25],
                ['titulo' => 'Completar el mueble', 'descripcion' => 'Agrega piezas faltantes y define cómo se ensamblan.', 'minutos' => 35],
                ['titulo' => 'Calcular y cortar', 'descripcion' => 'Revisa despiece, corte, costos y PDF.', 'minutos' => 15],
            ],
            'herrajes' => [],
        ];
    }

}
