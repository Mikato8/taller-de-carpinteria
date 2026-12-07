<?php

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Database;
use App\Domain\Conocimiento\Dimensiones;

$pdo = Database::pdo();
$driver = (string) $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
$columnas = 10;
$tamLote = 150;

$consulta = $pdo->query(
    "SELECT id, fuente_nombre, pagina, texto
     FROM corpus_ia
     WHERE usuario_id IS NULL
       AND (texto LIKE '%cm%' OR texto LIKE '%mm%' OR texto LIKE '%pulg%' OR texto LIKE '%in%')
     ORDER BY id"
);

$leidos = 0;
$candidatos = 0;
$nuevos = 0;
$lote = [];

$insertarLote = static function (array $lote) use ($pdo, $driver, $columnas): int {
    if ($lote === []) {
        return 0;
    }
    $filas = [];
    $valores = [];
    foreach ($lote as $fila) {
        $filas[] = '(' . implode(',', array_fill(0, $columnas, '?')) . ')';
        foreach ($fila as $valor) {
            $valores[] = $valor;
        }
    }
    $sql = 'INSERT INTO corpus_dimensiones
        (corpus_id, fuente_nombre, pagina, unidad, valor_original, valor_mm, tipo, contexto, confianza, hash)
        VALUES ' . implode(',', $filas)
        . ($driver === 'pgsql' ? ' ON CONFLICT (hash) DO NOTHING' : '');
    if ($driver !== 'pgsql') {
        $sql = str_replace('INSERT INTO', 'INSERT IGNORE INTO', $sql);
    }
    $st = $pdo->prepare($sql);
    $st->execute($valores);
    return $st->rowCount();
};

while ($fila = $consulta->fetch()) {
    $leidos++;
    foreach (Dimensiones::extraer((string) $fila['texto']) as $d) {
        $candidatos++;
        $lote[] = [
            (int) $fila['id'],
            mb_substr((string) $fila['fuente_nombre'], 0, 255),
            $fila['pagina'] !== null ? (int) $fila['pagina'] : null,
            $d['unidad'],
            $d['valor_original'],
            $d['valor_mm'],
            $d['tipo'],
            $d['contexto'],
            $d['confianza'],
            hash('sha256', $fila['id'] . '|' . $d['offset'] . '|' . $d['valor_original'] . '|' . $d['unidad']),
        ];
        if (count($lote) >= $tamLote) {
            $pdo->beginTransaction();
            $nuevos += $insertarLote($lote);
            $pdo->commit();
            $lote = [];
        }
    }
    if ($leidos % 5000 === 0) {
        echo "… {$leidos} fragmentos, {$candidatos} candidatos, {$nuevos} nuevos\n";
    }
}
if ($lote !== []) {
    $pdo->beginTransaction();
    $nuevos += $insertarLote($lote);
    $pdo->commit();
}
echo "Listo: {$leidos} fragmentos, {$candidatos} candidatos, {$nuevos} dimensiones." . PHP_EOL;
