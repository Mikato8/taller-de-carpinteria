<?php

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Database;

$catalogo = require BASE_PATH . '/config/catalogo.php';
$pdo = Database::pdo();

$contar = static fn (string $tabla): int => (int) $pdo->query("SELECT COUNT(*) FROM {$tabla}")->fetchColumn();

$existentes = static fn (string $tabla, string $campo): array => array_column(
    $pdo->query("SELECT {$campo} FROM {$tabla}")->fetchAll(),
    $campo
);

$skusMaterial = $existentes('materiales', 'sku');
$sql = 'INSERT INTO materiales
        (sku, nombre, categoria, espesor_mm, largo_mm, ancho_mm, unidad_venta, precio_m2_mxn,
         precio_pieza_mxn, densidad_kg_m3, modulo_elastico_mpa, formaldehido_clase,
         declara_emision_formaldehido, norma_referencia_emision, para_principiante, cuidados_json, activo)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)';
$st = $pdo->prepare($sql);
$nuevos = 0;
foreach ($catalogo['materiales'] as $m) {
        if (in_array($m['sku'], $skusMaterial, true)) {
            continue;
        }
        $nuevos++;
        $esCanto = ($m['categoria'] ?? '') === 'canto';
        $st->execute([
            $m['sku'],
            $m['nombre'],
            $m['categoria'],
            $m['espesor_mm'],
            $m['largo_mm'],
            $m['ancho_mm'],
            $esCanto ? 'm' : 'm2',
            $esCanto ? null : $m['precio_m2_mxn'],
            $esCanto ? ($m['precio_metro_mxn'] ?? 18.0) : null,
            $m['densidad_kg_m3'],
            $m['modulo_elastico_mpa'],
            $m['formaldehido_clase'],
            $m['declara_emision_formaldehido'],
            $m['norma_referencia_emision'],
            $m['para_principiante'],
            json_encode($m['cuidados'] ?? [], JSON_UNESCAPED_UNICODE),
        ]);
}
echo "Materiales: {$nuevos} insertados, " . count($skusMaterial) . " ya existían.\n";

if ($contar('herrajes') === 0) {
    $sql = 'INSERT INTO herrajes (sku, nombre, categoria, precio_mxn, unidad, especificacion, activo)
            VALUES (?, ?, ?, ?, ?, ?, 1)';
    $st = $pdo->prepare($sql);
    foreach ($catalogo['herrajes'] as $h) {
        $st->execute([$h['sku'], $h['nombre'], $h['categoria'], $h['precio_mxn'], $h['unidad'], $h['especificacion']]);
    }
    echo 'Herrajes: ' . count($catalogo['herrajes']) . " insertados.\n";
} else {
    echo "Herrajes: ya hay datos, no se tocan.\n";
}

if ($contar('uniones') === 0) {
    $sql = 'INSERT INTO uniones
        (clave, nombre, tipo, espesor_min_mm, espesor_max_mm, herramienta, fijacion,
         resistencia_relativa, desarmable, tiempo_min, costo_mxn, activo)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)';
    $st = $pdo->prepare($sql);
    foreach ($catalogo['uniones'] as $u) {
        $st->execute([
            $u['clave'], $u['nombre'], $u['tipo'], $u['espesor_min_mm'], $u['espesor_max_mm'],
            $u['herramienta'], $u['fijacion'], $u['resistencia_relativa'], $u['desarmable'],
            $u['tiempo_min'], $u['costo_mxn'],
        ]);
    }
    echo 'Uniones: ' . count($catalogo['uniones']) . " insertadas.\n";
} else {
    echo "Uniones: ya hay datos, no se tocan.\n";
}
