<?php

declare(strict_types=1);

namespace App\Domain;

use App\Domain\Plantillas\Catalogo as Plantillas;
use InvalidArgumentException;

/**
 * Normaliza y valida la especificación que llega del navegador.
 * Todo se guarda en milímetros enteros y MXN.
 */
final class Spec
{
    public static function normalizar(array $in): array
    {
        $espacio = is_array($in['espacio'] ?? null) ? $in['espacio'] : [];
        $parametros = is_array($in['parametros'] ?? null) ? $in['parametros'] : [];
        $materiales = is_array($in['materiales'] ?? null) ? $in['materiales'] : [];
        $costos = is_array($in['costos'] ?? null) ? $in['costos'] : [];
        $uso = is_array($in['uso'] ?? null) ? $in['uso'] : [];
        $acabado = is_array($in['acabado'] ?? null) ? $in['acabado'] : [];

        $tipo = (string) ($in['tipo'] ?? 'closet');
        if (!in_array($tipo, ['closet', 'librero', 'escritorio', 'plantilla'], true)) {
            $tipo = 'closet';
        }

        $plantillaClave = preg_replace('/[^a-z0-9-]/', '', strtolower((string) ($in['plantilla_clave'] ?? ''))) ?? '';
        $definicion = $tipo === 'plantilla' ? Plantillas::definicion($plantillaClave) : null;
        if ($tipo === 'plantilla' && $definicion === null) {
            throw new InvalidArgumentException('La plantilla seleccionada no existe.');
        }

        $d = match ($tipo) {
            'librero' => ['ancho' => 900, 'alto' => 2000, 'fondo' => 300, 'modulos' => 2, 'puertas' => 0, 'entrepanos' => 4, 'cajones' => 0, 'zocalo' => 0],
            'escritorio' => ['ancho' => 1200, 'alto' => 750, 'fondo' => 600, 'modulos' => 1, 'puertas' => 0, 'entrepanos' => 0, 'cajones' => 1, 'zocalo' => 0],
            'plantilla' => [
                'ancho' => (int) $definicion['dimensiones']['ancho_mm'],
                'alto' => (int) $definicion['dimensiones']['alto_mm'],
                'fondo' => (int) $definicion['dimensiones']['fondo_mm'],
                'modulos' => 1, 'puertas' => 0, 'entrepanos' => 0, 'cajones' => 0, 'zocalo' => 0,
            ],
            default => ['ancho' => 1800, 'alto' => 2200, 'fondo' => 600, 'modulos' => 3, 'puertas' => 3, 'entrepanos' => 2, 'cajones' => 0, 'zocalo' => 100],
        };

        $spec = [
            'tipo' => $tipo,
            'plantilla_clave' => $plantillaClave,
            'espacio' => [
                'ancho_mm' => self::entero($espacio['ancho_mm'] ?? $d['ancho'], 300, 4000, 'ancho del espacio'),
                'alto_mm' => self::entero($espacio['alto_mm'] ?? $d['alto'], 300, 3000, 'alto del espacio'),
                'fondo_mm' => self::entero($espacio['fondo_mm'] ?? $d['fondo'], 200, 900, 'fondo del espacio'),
            ],
            'parametros' => [
                'modulos' => self::entero($parametros['modulos'] ?? $d['modulos'], 1, 6, 'módulos'),
                'puertas' => self::entero($parametros['puertas'] ?? $d['puertas'], 0, 6, 'puertas'),
                'entrepanos' => self::entero($parametros['entrepanos'] ?? $d['entrepanos'], 0, 5, 'entrepaños por módulo'),
                'cajones' => self::entero($parametros['cajones'] ?? $d['cajones'], 0, 3, 'cajones'),
                'zocalo_mm' => self::entero($parametros['zocalo_mm'] ?? $d['zocalo'], 0, 200, 'zócalo'),
                'holgura_mm' => self::entero($parametros['holgura_mm'] ?? 2, 0, 20, 'holgura de instalación'),
                'altura_barra_mm' => self::entero($parametros['altura_barra_mm'] ?? ($tipo === 'plantilla' ? 0 : 1900), 0, 2500, 'altura de barra'),
            ],
            'materiales' => [
                'cuerpo' => self::sku($materiales['cuerpo'] ?? ($tipo === 'plantilla' ? 'pino-20-macizo' : 'mdf-18-blanco')),
                'fondo' => self::sku($materiales['fondo'] ?? 'mdf-5-blanco'),
                'canto' => self::sku($materiales['canto'] ?? 'canto-pvc-1'),
            ],
            'acabado' => [
                'clave' => self::texto($acabado['clave'] ?? 'barniz-agua', 40),
            ],
            'uso' => [
                'infantil' => (bool) ($uso['infantil'] ?? false),
                'carga' => self::texto($uso['carga'] ?? 'ropa', 30),
            ],
            'costos' => [
                'margen' => self::decimal($costos['margen'] ?? 0.35, 0, 0.9, 'margen'),
                'tarifa_hora' => self::decimal($costos['tarifa_hora'] ?? 180, 0, 2000, 'tarifa por hora'),
                'instalacion_mxn' => self::decimal($costos['instalacion_mxn'] ?? 850, 0, 50000, 'instalación'),
                'traslado_mxn' => self::decimal($costos['traslado_mxn'] ?? 0, 0, 20000, 'traslado'),
                'iva_pct' => self::decimal($costos['iva_pct'] ?? 16, 0, 30, 'IVA'),
                'presupuesto_mxn' => self::decimal($costos['presupuesto_mxn'] ?? 0, 0, 500000, 'presupuesto'),
            ],
        ];

        $espacio = $spec['espacio'];
        $par = $spec['parametros'];

        if ($espacio['alto_mm'] - $par['zocalo_mm'] < 400) {
            throw new InvalidArgumentException('El alto útil debe ser de al menos 400 mm después del zócalo.');
        }
        if ($par['puertas'] > 0 && intdiv($espacio['ancho_mm'], $par['puertas']) < 200) {
            throw new InvalidArgumentException('Cada puerta necesita al menos 200 mm de ancho.');
        }
        if ($par['cajones'] > 0 && $espacio['fondo_mm'] < 350) {
            throw new InvalidArgumentException('Un cajón necesita al menos 350 mm de fondo.');
        }

        return $spec;
    }

    private static function entero(mixed $valor, int $min, int $max, string $campo): int
    {
        if (!is_numeric($valor)) {
            throw new InvalidArgumentException("El campo «{$campo}» debe ser un número.");
        }
        $n = (int) round((float) $valor);
        if ($n < $min || $n > $max) {
            throw new InvalidArgumentException("El campo «{$campo}» debe estar entre {$min} y {$max}.");
        }
        return $n;
    }

    private static function decimal(mixed $valor, float $min, float $max, string $campo): float
    {
        if (!is_numeric($valor)) {
            throw new InvalidArgumentException("El campo «{$campo}» debe ser un número.");
        }
        $n = (float) $valor;
        if ($n < $min || $n > $max) {
            throw new InvalidArgumentException("El campo «{$campo}» debe estar entre {$min} y {$max}.");
        }
        return $n;
    }

    private static function sku(mixed $valor): string
    {
        $sku = (string) $valor;
        if (!preg_match('/^[a-z0-9._-]{2,60}$/', $sku)) {
            throw new InvalidArgumentException('El código de material no es válido.');
        }
        return $sku;
    }

    private static function texto(mixed $valor, int $max): string
    {
        $texto = trim(strip_tags((string) $valor));
        if ($texto === '' || mb_strlen($texto) > $max) {
            throw new InvalidArgumentException('Hay un texto vacío o demasiado largo.');
        }
        return $texto;
    }
}
