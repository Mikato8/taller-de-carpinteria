<?php

declare(strict_types=1);

/**
 * Contexto de descubrimiento para la IA: metadatos públicos del índice
 * Woodworker's Archive. NO copia planos, medidas, listas de corte ni
 * instrucciones; solo título, autor, categoría, precio y enlace.
 *
 * Uso: php bin/seed-catalogo-externo.php
 */

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Database;

$base = 'https://woodworkersarchive.com';
$planes = [
    ['Farmhouse Coffee Table [Beginner/Under $40]', 'Ana White', 'Living room', 'Gratis', '/plan/farmhouse-coffee-table-beginnerunder-40-4611a25b'],
    ['Quick to Build Tool Cabinet', 'Fine Woodworking', 'Kitchen/Storage/Workshop', 'Gratis', '/plan/quick-to-build-tool-cabinet-4492bdad'],
    ['Small Raised Planter Stands', 'Ana White', 'Outdoor', 'Gratis', '/plan/small-raised-planter-stands-05a6c2e0'],
    ['Rolling Work Seat and Tool-Storage Cart', 'Kreg Tool', 'Garage/Workshop', 'Gratis', '/plan/rolling-work-seat-and-tool-storage-cart-b439ee16'],
    ['DIY Double Chair Bench With Table', 'construct101.com', 'Outdoor', 'Gratis', '/plan/diy-double-chair-bench-with-table-0f4dca1e'],
    ['10×10 Pergola Plans | Free PDF Download', 'construct101.com', 'Outdoor', 'Gratis', '/plan/1010-pergola-plans-free-pdf-download-10e29979'],
    ['Sofa Table Desk Plan', 'Rockler', 'Living room/Office', 'Gratis', '/plan/sofa-table-desk-plan-25790196'],
    ['Free Plan: 3-in-1 Joinery Jig for the Tablesaw', 'Fine Woodworking', 'Workshop', 'Gratis', '/plan/free-plan-3-in-1-joinery-jig-for-the-tablesaw-031abcf9'],
    ['Full Length Mirror with Sliding Storage Cabinet', 'Ana White', 'Bedroom/Kitchen/Storage', 'Gratis', '/plan/full-length-mirror-with-sliding-storage-cabinet-07d9ee9a'],
    ['Modern Wine and Glasses Caddy', 'Ana White', 'Misc', 'Gratis', '/plan/modern-wine-and-glasses-caddy-462f510f'],
    ['Free Tote Storage Rack Configurator', 'Ana White', 'Misc/Storage', 'Gratis', '/plan/free-tote-storage-rack-configurator-407bb96b'],
    ['Coffee Table [Modern Farmhouse Collection]', 'Ana White', 'Living room', 'Gratis', '/plan/coffee-table-modern-farmhouse-collection-e0a614af'],
    ['DIY Miter Saw Bench!', 'Shanty 2 Chic', 'Outdoor/Workshop', 'Gratis', '/plan/diy-miter-saw-bench-02eee17b'],
    ['Planter Box with Storage Plans', 'MyOutdoorPlans', 'Outdoor', 'Gratis', '/plan/planter-box-with-storage-plans-0f99bfc6'],
    ['Farmhouse Coffee Table with Storage', 'Kreg Tool', 'Living room', 'Gratis', '/plan/farmhouse-coffee-table-with-storage-387186bf'],
];

$pdo = Database::pdo();
$existe = $pdo->prepare('SELECT id FROM corpus_ia WHERE hash = ? LIMIT 1');
$insertar = $pdo->prepare(
    "INSERT INTO corpus_ia (tipo, titulo, texto, url, fuente_nombre, hash, activo, tokens)
     VALUES ('guia', ?, ?, ?, 'Woodworker’s Archive · índice', ?, 1, ?)"
);

$nuevos = 0;
$existentes = 0;
$pdo->beginTransaction();
try {
    foreach ($planes as [$titulo, $autor, $categoria, $precio, $ruta]) {
        $url = $base . $ruta;
        $texto = "Plan «{$titulo}» de {$autor}. Categoría: {$categoria}. Precio: {$precio}. "
            . "Ficha de descubrimiento: {$url}. "
            . 'Este registro solo indica que el plan existe y dónde encontrarlo; no contiene medidas, lista de corte ni instrucciones. Consulta el plan original en el creador.';
        $hash = hash('sha256', 'wa|' . $ruta);
        $existe->execute([$hash]);
        if ($existe->fetch()) {
            $existentes++;
            continue;
        }
        $insertar->execute([
            'Plan externo: ' . mb_substr($titulo, 0, 150),
            $texto,
            $url,
            $hash,
            (int) ceil(mb_strlen($texto) / 4),
        ]);
        $nuevos++;
    }
    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, 'Error al sembrar catálogo: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}

echo "Catálogo externo: {$nuevos} nuevos, {$existentes} ya existían." . PHP_EOL;
