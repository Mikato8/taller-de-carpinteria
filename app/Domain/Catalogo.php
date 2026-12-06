<?php

declare(strict_types=1);

namespace App\Domain;

use App\Core\Database;
use Throwable;

/**
 * Catálogo de materiales y herrajes.
 * Lee de MariaDB; si la tabla está vacía o falla, usa config/catalogo.php.
 */
final class Catalogo
{
    private static ?array $datos = null;

    public static function datos(): array
    {
        if (self::$datos !== null) {
            return self::$datos;
        }

        $base = require BASE_PATH . '/config/catalogo.php';

        try {
            $pdo = Database::pdo();

            $materiales = $pdo->query(
                'SELECT sku, nombre, categoria, espesor_mm, largo_mm, ancho_mm,
                        precio_m2_mxn, precio_pieza_mxn, unidad_venta,
                        densidad_kg_m3, modulo_elastico_mpa, formaldehido_clase,
                        declara_emision_formaldehido, norma_referencia_emision, para_principiante,
                        cuidados_json
                 FROM materiales WHERE activo = 1 ORDER BY categoria, espesor_mm'
            )->fetchAll();

            if ($materiales !== []) {
                $base['materiales'] = array_map(static function (array $m): array {
                    foreach (['espesor_mm', 'largo_mm', 'ancho_mm'] as $campo) {
                        $m[$campo] = $m[$campo] !== null ? (int) $m[$campo] : null;
                    }
                    foreach (['precio_m2_mxn', 'precio_pieza_mxn'] as $campo) {
                        $m[$campo] = $m[$campo] !== null ? (float) $m[$campo] : null;
                    }
                    if (($m['categoria'] ?? '') === 'canto') {
                        $m['precio_metro_mxn'] = (float) ($m['precio_pieza_mxn'] ?? 18.0);
                    }
                    foreach (['densidad_kg_m3', 'modulo_elastico_mpa'] as $campo) {
                        $m[$campo] = $m[$campo] !== null ? (float) $m[$campo] : null;
                    }
                    $m['declara_emision_formaldehido'] = (bool) $m['declara_emision_formaldehido'];
                    $m['cuidados'] = json_decode((string) ($m['cuidados_json'] ?? '[]'), true) ?: [];
                    unset($m['cuidados_json']);
                    return $m;
                }, $materiales);
            }

            $herrajes = $pdo->query(
                'SELECT sku, nombre, categoria, precio_mxn, unidad, especificacion
                 FROM herrajes WHERE activo = 1 ORDER BY categoria'
            )->fetchAll();
            if ($herrajes !== []) {
                $base['herrajes'] = array_map(static function (array $h): array {
                    $h['precio_mxn'] = (float) $h['precio_mxn'];
                    return $h;
                }, $herrajes);
            }
        } catch (Throwable $e) {
            error_log('catalogo: ' . $e->getMessage());
        }

        return self::$datos = $base;
    }

    /** @return array<string, array> */
    public static function materiales(): array
    {
        $salida = [];
        foreach (self::datos()['materiales'] as $m) {
            $salida[(string) $m['sku']] = $m;
        }
        return $salida;
    }

    public static function material(string $sku): ?array
    {
        return self::materiales()[$sku] ?? null;
    }

    /** @return array<string, array> */
    public static function herrajes(): array
    {
        $salida = [];
        foreach (self::datos()['herrajes'] as $h) {
            $salida[(string) $h['sku']] = $h;
        }
        return $salida;
    }

    public static function precioHerraje(string $sku): float
    {
        return (float) (self::herrajes()[$sku]['precio_mxn'] ?? 0.0);
    }

    public static function precioCanto(): float
    {
        foreach (self::datos()['materiales'] as $m) {
            if (($m['categoria'] ?? '') === 'canto') {
                return (float) ($m['precio_metro_mxn'] ?? $m['precio_m2_mxn'] ?? 18.0);
            }
        }
        return 18.0;
    }
}
