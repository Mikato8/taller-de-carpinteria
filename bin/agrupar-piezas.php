<?php

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Database;
use App\Domain\Conocimiento\AgrupadorPiezas;

$pdo = Database::pdo();
$driver = (string) $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
$consulta = $pdo->query(
    "SELECT id, fuente_nombre, pagina, texto
     FROM corpus_ia
     WHERE usuario_id IS NULL
       AND (texto ILIKE '%cantidad%' OR texto ILIKE '%pieza%' OR texto ILIKE '%despiece%' OR texto ILIKE '%material%')
     ORDER BY id"
);

$nuevos = 0;
$total = 0;
$lote = [];
$insertarLote = static function (array $lote) use ($pdo, $driver): int {
    if ($lote === []) return 0;
    $filas = [];
    $valores = [];
    foreach ($lote as $fila) {
        $filas[] = '(' . implode(',', array_fill(0, 11, '?')) . ')';
        foreach ($fila as $v) $valores[] = $v;
    }
    $sql = 'INSERT INTO corpus_piezas
        (corpus_id, fuente_nombre, pagina, nombre, cantidad, largo_mm, ancho_mm, espesor_mm, confianza, contexto, hash)
        VALUES ' . implode(',', $filas)
        . ($driver === 'pgsql' ? ' ON CONFLICT (hash) DO NOTHING' : '');
    if ($driver !== 'pgsql') $sql = str_replace('INSERT INTO', 'INSERT IGNORE INTO', $sql);
    $st = $pdo->prepare($sql);
    $st->execute($valores);
    return $st->rowCount();
};

while ($fila = $consulta->fetch()) {
    foreach (AgrupadorPiezas::extraer((string) $fila['texto']) as $pieza) {
        $total++;
        $hash = hash('sha256', $fila['id'] . '|' . $pieza['offset'] . '|' . $pieza['nombre'] . '|' . $pieza['largo_mm'] . '|' . $pieza['ancho_mm'] . '|' . $pieza['espesor_mm']);
        $lote[] = [
            (int) $fila['id'],
            mb_substr((string) $fila['fuente_nombre'], 0, 255),
            $fila['pagina'] !== null ? (int) $fila['pagina'] : null,
            $pieza['nombre'],
            $pieza['cantidad'],
            $pieza['largo_mm'],
            $pieza['ancho_mm'],
            $pieza['espesor_mm'],
            $pieza['confianza'],
            $pieza['contexto'],
            $hash,
        ];
        if (count($lote) >= 150) {
            $pdo->beginTransaction();
            $nuevos += $insertarLote($lote);
            $pdo->commit();
            $lote = [];
        }
    }
}
if ($lote !== []) {
    $pdo->beginTransaction();
    $nuevos += $insertarLote($lote);
    $pdo->commit();
}
echo "Piezas candidatas: {$total} detectadas, {$nuevos} nuevas." . PHP_EOL;
