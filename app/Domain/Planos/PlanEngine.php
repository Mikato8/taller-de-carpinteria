<?php

declare(strict_types=1);

namespace App\Domain\Planos;

use App\Domain\Corte\Guillotina;
use App\Domain\Costos\Calculadora;
use App\Domain\Ensamble\Generador as Ensamble;
use App\Domain\Metricas;
use InvalidArgumentException;

final class PlanEngine
{
    private const MATERIAL_CUERPO = 'mdf-18-blanco';
    private const MATERIAL_FONDO = 'mdf-5-blanco';

    /**
     * Valida y normaliza una definición de plano.
     * @param array<string,mixed> $definicion
     * @return array<string,mixed>
     */
    public static function validar(array $definicion): array
    {
        $clave = preg_replace('/[^a-z0-9-]/', '-', strtolower(trim((string) ($definicion['clave'] ?? '')))) ?? '';
        $clave = trim($clave, '-');
        if (mb_strlen($clave) < 2 || mb_strlen($clave) > 80) {
            throw new InvalidArgumentException('La clave debe tener de 2 a 80 caracteres (letras, números y guiones).');
        }

        $nombre = trim((string) ($definicion['nombre'] ?? ''));
        if (mb_strlen($nombre) < 2 || mb_strlen($nombre) > 160) {
            throw new InvalidArgumentException('El nombre debe tener de 2 a 160 caracteres.');
        }

        $parametros = [];
        $vistos = [];
        foreach (array_slice((array) ($definicion['parametros'] ?? []), 0, 12) as $parametro) {
            if (!is_array($parametro)) {
                continue;
            }
            $pClave = preg_replace('/[^a-z0-9_]/', '', strtolower((string) ($parametro['clave'] ?? ''))) ?? '';
            if ($pClave === '' || isset($vistos[$pClave])) {
                continue;
            }
            $vistos[$pClave] = true;
            $min = self::numero($parametro['min'] ?? 0, 'mínimo');
            $max = self::numero($parametro['max'] ?? 0, 'máximo');
            $default = self::numero($parametro['default'] ?? $min, 'valor por defecto');
            if ($max <= $min) {
                throw new InvalidArgumentException('En el parámetro «' . $pClave . '» el máximo debe ser mayor que el mínimo.');
            }
            $default = max($min, min($max, $default));
            $parametros[] = [
                'clave' => $pClave,
                'etiqueta' => mb_substr(trim((string) ($parametro['etiqueta'] ?? $pClave)), 0, 80),
                'min' => $min,
                'max' => $max,
                'default' => $default,
                'paso' => max(1, self::numero($parametro['paso'] ?? 1, 'paso')),
            ];
            if (count($parametros) >= 12) {
                break;
            }
        }
        if ($parametros === []) {
            throw new InvalidArgumentException('Agrega al menos un parámetro de medida.');
        }

        $piezas = [];
        foreach (array_slice((array) ($definicion['piezas'] ?? []), 0, 40) as $pieza) {
            if (!is_array($pieza)) {
                continue;
            }
            $etiqueta = trim((string) ($pieza['etiqueta'] ?? ''));
            if ($etiqueta === '') {
                continue;
            }
            $previas = is_array($pieza['formulas'] ?? null) ? $pieza['formulas'] : [];
            $formulas = [
                'cantidad' => self::formula($pieza['cantidad'] ?? ($previas['cantidad'] ?? '1'), 'cantidad de ' . $etiqueta),
                'largo' => self::formula($pieza['largo'] ?? ($previas['largo'] ?? ''), 'largo de ' . $etiqueta),
                'ancho' => self::formula($pieza['ancho'] ?? ($previas['ancho'] ?? ''), 'ancho de ' . $etiqueta),
                'espesor' => self::formula($pieza['espesor'] ?? ($previas['espesor'] ?? ''), 'espesor de ' . $etiqueta),
                'cantos' => self::formula($pieza['cantos'] ?? ($previas['cantos'] ?? '0'), 'cantos de ' . $etiqueta),
            ];
            $piezas[] = [
                'etiqueta' => mb_substr($etiqueta, 0, 80),
                'material' => ($pieza['material'] ?? 'cuerpo') === 'fondo' ? 'fondo' : 'cuerpo',
                'veta' => (string) ($pieza['veta'] ?? 'largo'),
                'cantidad' => $formulas['cantidad'],
                'largo' => $formulas['largo'],
                'ancho' => $formulas['ancho'],
                'espesor' => $formulas['espesor'],
                'cantos' => $formulas['cantos'],
                'formulas' => $formulas,
                'notas' => mb_substr(trim((string) ($pieza['notas'] ?? '')), 0, 200),
            ];
            if (count($piezas) >= 40) {
                break;
            }
        }
        if ($piezas === []) {
            throw new InvalidArgumentException('Agrega al menos una pieza con largo, ancho y espesor.');
        }

        $pasos = [];
        foreach (array_slice((array) ($definicion['pasos'] ?? []), 0, 30) as $paso) {
            if (!is_array($paso)) {
                continue;
            }
            $titulo = trim((string) ($paso['titulo'] ?? ''));
            if ($titulo === '') {
                continue;
            }
            $pasos[] = [
                'titulo' => mb_substr($titulo, 0, 160),
                'descripcion' => mb_substr(trim((string) ($paso['descripcion'] ?? '')), 0, 1000),
                'minutos' => max(1, min(600, (int) ($paso['minutos'] ?? 15))),
            ];
        }

        $herrajes = [];
        foreach ((array) ($definicion['herrajes'] ?? []) as $sku => $cantidad) {
            if (is_string($sku) && is_numeric($cantidad) && (int) $cantidad > 0) {
                $herrajes[mb_substr($sku, 0, 60)] = min(500, (int) $cantidad);
            }
        }

        $ensamble = [];
        foreach ((array) ($definicion['ensamble']['piezas'] ?? []) as $etiqueta => $regla) {
            if (!is_string($etiqueta) || !is_array($regla)) {
                continue;
            }
            $dim = array_values((array) ($regla['dim'] ?? []));
            $pos = array_values((array) ($regla['pos'] ?? []));
            if (count($dim) !== 3 || !is_numeric($dim[0]) || !is_numeric($dim[1]) || !is_numeric($dim[2])) {
                continue;
            }
            $posiciones = [];
            foreach (array_slice($pos, 0, 200) as $p) {
                if (is_array($p) && count($p) >= 3 && is_numeric($p[0]) && is_numeric($p[1]) && is_numeric($p[2])) {
                    $posiciones[] = [(int) $p[0], (int) $p[1], (int) $p[2]];
                }
            }
            if ($posiciones !== []) {
                $ensamble[$etiqueta] = ['dim' => [(int) $dim[0], (int) $dim[1], (int) $dim[2]], 'pos' => $posiciones];
            }
        }

        return [
            'clave' => $clave,
            'nombre' => $nombre,
            'categoria' => mb_substr(trim((string) ($definicion['categoria'] ?? 'Taller')), 0, 40),
            'descripcion' => mb_substr(trim((string) ($definicion['descripcion'] ?? '')), 0, 1000),
            'advertencia' => mb_substr(trim((string) ($definicion['advertencia'] ?? '')), 0, 500),
            'parametros' => $parametros,
            'piezas' => $piezas,
            'pasos' => $pasos,
            'herrajes' => $herrajes,
            'ensamble' => ['piezas' => $ensamble],
        ];
    }

    /**
     * @param array<string,mixed> $definicion
     * @param array<string,mixed> $entrada
     * @return array<string,mixed>
     */
    public static function calcular(array $definicion, array $entrada = []): array
    {
        $plan = self::validar($definicion);
        $parametros = self::resolverParametros($plan['parametros'], $entrada);
        $paneles = [];
        $indice = 1;

        foreach ($plan['piezas'] as $pieza) {
            $f = $pieza['formulas'];
            $cantidad = (int) round(Formula::evaluar($f['cantidad'], $parametros));
            $largo = (int) round(Formula::evaluar($f['largo'], $parametros));
            $ancho = (int) round(Formula::evaluar($f['ancho'], $parametros));
            $espesor = (int) round(Formula::evaluar($f['espesor'], $parametros));
            $cantos = max(0, (int) round(Formula::evaluar($f['cantos'], $parametros)));
            if ($cantidad < 1) {
                continue;
            }
            if ($cantidad > 200) {
                throw new InvalidArgumentException('La pieza «' . $pieza['etiqueta'] . '» pide más de 200 unidades. Reduce la cantidad.');
            }
            if ($largo < 1 || $ancho < 1 || $espesor < 1) {
                throw new InvalidArgumentException('La pieza «' . $pieza['etiqueta'] . '» dio una medida menor a 1 mm. Revisa sus fórmulas.');
            }
            if ($largo > 3000 || $ancho > 1500 || $espesor > 100) {
                throw new InvalidArgumentException('La pieza «' . $pieza['etiqueta'] . '» excede el tamaño máximo de tablero (3000 × 1500 mm).');
            }
            $paneles[] = [
                'id' => sprintf('pl%02d', $indice++),
                'etiqueta' => $pieza['etiqueta'],
                'rol' => 'estructura',
                'material_sku' => $pieza['material'] === 'fondo' ? self::MATERIAL_FONDO : self::MATERIAL_CUERPO,
                'largo_mm' => $largo,
                'ancho_mm' => $ancho,
                'espesor_mm' => $espesor,
                'cantidad' => $cantidad,
                'veta' => in_array($pieza['veta'], ['largo', 'ancho', 'ninguna'], true) ? $pieza['veta'] : 'largo',
                'cantos_mm' => $cantos,
                'notas' => $pieza['notas'],
                'dim' => ['dx' => $largo, 'dy' => $espesor, 'dz' => $ancho],
                'posiciones' => [],
            ];
        }
        if ($paneles === []) {
            throw new InvalidArgumentException('El plano no generó ninguna pieza con las medidas dadas.');
        }
        $paneles = Ubicador::asignar($paneles);
        if (($plan['ensamble']['piezas'] ?? []) !== []) {
            $paneles = Ensamble3D::aplicarDefinicion($plan, $paneles)['paneles'];
        }

        $ancho = (int) ($parametros['ancho'] ?? max(array_column($paneles, 'largo_mm')));
        $alto = (int) ($parametros['alto'] ?? max(array_column($paneles, 'ancho_mm')));
        $fondo = (int) ($parametros['fondo'] ?? max(array_column($paneles, 'espesor_mm')));
        $spec = [
            'tipo' => 'plano',
            'plan_clave' => $plan['clave'],
            'plan_nombre' => $plan['nombre'],
            'plan_parametros' => $parametros,
            'espacio' => [
                'ancho_mm' => max(1, $ancho),
                'alto_mm' => max(1, $alto),
                'fondo_mm' => max(1, $fondo),
            ],
            'parametros' => [
                'modulos' => 1, 'puertas' => 0, 'entrepanos' => 0, 'cajones' => 0,
                'zocalo_mm' => 0, 'holgura_mm' => 0, 'altura_barra_mm' => 0,
            ],
            'materiales' => [
                'cuerpo' => self::MATERIAL_CUERPO,
                'fondo' => self::MATERIAL_FONDO,
                'canto' => 'canto-pvc-1',
            ],
            'acabado' => ['clave' => 'barniz-agua'],
            'uso' => ['infantil' => false, 'carga' => 'general'],
            'costos' => [
                'margen' => 0.35, 'tarifa_hora' => 180, 'instalacion_mxn' => 0,
                'traslado_mxn' => 0, 'iva_pct' => 16, 'presupuesto_mxn' => 0,
            ],
            'plan_herrajes' => $plan['herrajes'],
            'plan_pasos' => $plan['pasos'],
            'ensamble_3d' => ($plan['ensamble']['piezas'] ?? []) !== [],
        ];

        $planCorte = Guillotina::optimizar($paneles, \App\Domain\Catalogo::materiales());
        $costos = Calculadora::calcular($spec, $paneles, $planCorte);
        $ensamble = Ensamble::generar($spec, $paneles);

        return [
            'spec' => $spec,
            'parametros' => $parametros,
            'paneles' => $paneles,
            'metricas' => Metricas::calcular($paneles),
            'corte' => $planCorte,
            'costos' => $costos,
            'ensamble' => $ensamble,
            'planos' => ['alzado' => \App\Domain\Exportacion\Svg::alzado($spec, $paneles)],
        ];
    }

    /**
     * @param list<array<string,mixed>> $definicionParametros
     * @param array<string,mixed> $entrada
     * @return array<string,float>
     */
    public static function resolverParametros(array $definicionParametros, array $entrada): array
    {
        $valores = [];
        foreach ($definicionParametros as $parametro) {
            $clave = (string) $parametro['clave'];
            $valor = $entrada[$clave] ?? $parametro['default'];
            if (!is_numeric($valor)) {
                throw new InvalidArgumentException('El parámetro «' . $clave . '» debe ser numérico.');
            }
            $valor = (float) $valor;
            if ($valor < $parametro['min'] || $valor > $parametro['max']) {
                throw new InvalidArgumentException('El parámetro «' . $clave . '» debe estar entre ' . $parametro['min'] . ' y ' . $parametro['max'] . '.');
            }
            $valores[$clave] = $valor;
        }
        return $valores;
    }

    /** @param array<string,mixed> $pieza */
    private static function formula(mixed $valor, string $contexto): string
    {
        $texto = trim((string) $valor);
        if ($texto === '') {
            throw new InvalidArgumentException('Falta la fórmula para ' . $contexto . '.');
        }
        return $texto;
    }

    private static function numero(mixed $valor, string $contexto): float
    {
        if (!is_numeric($valor)) {
            throw new InvalidArgumentException('El ' . $contexto . ' debe ser numérico.');
        }
        return (float) $valor;
    }
}
