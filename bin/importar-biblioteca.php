<?php

declare(strict_types=1);

/**
 * Importa texto (JSONL con {fuente?, titulo?, pagina, texto}) al corpus global.
 * Acepta una fuente fija o multifuente y hace inserciones por lotes.
 *
 * Uso:
 *   php bin/importar-biblioteca.php --archivo=storage/ocr/libros.jsonl \
 *     --fuente="Biblioteca de carpintería" --titulo="Biblioteca" \
 *     [--reemplazar] [--dry-run] [--lote=50]
 */

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Database;
use App\Domain\Biblioteca\Fragmentador;

$opciones = getopt('', ['archivo:', 'fuente:', 'titulo:', 'reemplazar', 'dry-run', 'lote:']);
$archivo = (string) ($opciones['archivo'] ?? '');
$fuenteFija = trim((string) ($opciones['fuente'] ?? 'Biblioteca importada'));
$tituloFijo = trim((string) ($opciones['titulo'] ?? $fuenteFija));
$reemplazar = array_key_exists('reemplazar', $opciones);
$dryRun = array_key_exists('dry-run', $opciones);
$lote = max(1, min(200, (int) ($opciones['lote'] ?? 50)));

$ruta = is_file($archivo) ? $archivo : BASE_PATH . '/' . ltrim($archivo, '/');
if ($archivo === '' || !is_file($ruta)) {
    fwrite(STDERR, "No existe el archivo: {$archivo}" . PHP_EOL);
    exit(1);
}

$pdo = Database::pdo();
if ($reemplazar) {
    if ($dryRun) {
        $st = $pdo->prepare('SELECT COUNT(*) FROM corpus_ia WHERE fuente_nombre = ? AND usuario_id IS NULL AND documento_id IS NULL');
        $st->execute([$fuenteFija]);
        echo 'Dry run: se borrarían ' . (int) $st->fetchColumn() . " fragmentos de {$fuenteFija}." . PHP_EOL;
    } else {
        $pdo->prepare('DELETE FROM corpus_ia WHERE fuente_nombre = ? AND usuario_id IS NULL AND documento_id IS NULL')
            ->execute([$fuenteFija]);
        echo "Fragmentos anteriores de {$fuenteFija} eliminados." . PHP_EOL;
    }
}

$hashes = [];
foreach ($pdo->query('SELECT hash FROM corpus_ia WHERE hash IS NOT NULL')->fetchAll(PDO::FETCH_COLUMN) as $h) {
    $hashes[(string) $h] = true;
}
echo 'Hashes existentes: ' . count($hashes) . PHP_EOL;

$paginas = 0;
$chunks = 0;
$nuevos = 0;
$existentes = 0;
$vacios = 0;
$inicio = microtime(true);
$pendientes = [];
$fuentes = [];

$columnas = '(tipo, titulo, texto, fuente_nombre, pagina, chunk_idx, hash, activo, tokens)';
$filaSql = "('guia', ?, ?, ?, ?, ?, ?, 1, ?)";

$insertarLote = static function (array $filas) use ($pdo, $columnas, $filaSql): void {
    $grupos = [];
    $parametros = [];
    foreach ($filas as $fila) {
        $grupos[] = $filaSql;
        foreach ($fila as $valor) {
            $parametros[] = $valor;
        }
    }
    $sql = 'INSERT INTO corpus_ia ' . $columnas . ' VALUES ' . implode(', ', $grupos);
    $pdo->prepare($sql)->execute($parametros);
};

$pdo->beginTransaction();
try {
    $manejador = fopen($ruta, 'rb');
    if ($manejador === false) {
        throw new RuntimeException('No se pudo abrir el JSONL.');
    }

    while (($linea = fgets($manejador)) !== false) {
        $linea = trim($linea);
        if ($linea === '') {
            continue;
        }
        $dato = json_decode($linea, true);
        if (!is_array($dato)) {
            continue;
        }
        $pagina = (int) ($dato['pagina'] ?? 0);
        $texto = trim((string) ($dato['texto'] ?? ''));
        if ($pagina <= 0) {
            continue;
        }
        $fuente = trim((string) ($dato['fuente'] ?? $fuenteFija));
        $tituloBase = trim((string) ($dato['titulo'] ?? $tituloFijo));
        if ($fuente === '') {
            $fuente = $fuenteFija;
        }
        if ($tituloBase === '') {
            $tituloBase = $tituloFijo;
        }
        $fuentes[$fuente] = true;
        $paginas++;

        if (mb_strlen($texto) < 40) {
            $vacios++;
            continue;
        }

        foreach (Fragmentador::fragmentar($texto, 1200, 150) as $indice => $fragmento) {
            $chunks++;
            $hash = hash('sha256', 'imp|' . $fuente . '|' . $pagina . '|' . $indice . '|' . $fragmento);
            if (isset($hashes[$hash])) {
                $existentes++;
                continue;
            }
            $hashes[$hash] = true;
            $nuevos++;
            $pendientes[] = [
                mb_substr($tituloBase . ' — pág. ' . $pagina, 0, 190),
                $fragmento,
                $fuente,
                $pagina,
                $indice,
                $hash,
                (int) ceil(mb_strlen($fragmento) / 4),
            ];
            if (count($pendientes) >= $lote) {
                if (!$dryRun) {
                    $insertarLote($pendientes);
                }
                $pendientes = [];
            }
            if ($chunks % 500 === 0) {
                echo "… {$paginas} páginas, {$chunks} fragmentos, {$nuevos} nuevos" . PHP_EOL;
            }
        }
    }
    fclose($manejador);

    if ($pendientes !== [] && !$dryRun) {
        $insertarLote($pendientes);
    }
    if ($dryRun) {
        $pdo->rollBack();
    } else {
        $pdo->commit();
    }
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, 'Error al importar: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}

$segundos = round(microtime(true) - $inicio, 1);
echo 'Importación ' . ($dryRun ? '(dry run) ' : '') . "lista en {$segundos}s." . PHP_EOL;
echo "Páginas: {$paginas} · vacías: {$vacios} · fragmentos: {$chunks} · nuevos: {$nuevos} · ya existían: {$existentes}" . PHP_EOL;
echo 'Fuentes: ' . count($fuentes) . PHP_EOL;
