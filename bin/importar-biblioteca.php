<?php

declare(strict_types=1);

/**
 * Importa texto OCR (JSONL con {pagina, texto}) al corpus global de la biblioteca.
 * Es idempotente por hash de fuente + página + fragmento.
 *
 * Uso:
 *   php bin/importar-biblioteca.php \
 *     --archivo=storage/ocr/manual-carpinteria.jsonl \
 *     --fuente="Manual completo de madera, carpintería y ebanistería" \
 *     --titulo="Manual de carpintería y ebanistería" \
 *     [--reemplazar] [--dry-run]
 */

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Database;
use App\Domain\Biblioteca\Fragmentador;

$opciones = getopt('', ['archivo:', 'fuente:', 'titulo:', 'reemplazar', 'dry-run']);
$archivo = (string) ($opciones['archivo'] ?? '');
$fuente = trim((string) ($opciones['fuente'] ?? 'Manual importado'));
$tituloBase = trim((string) ($opciones['titulo'] ?? $fuente));
$reemplazar = array_key_exists('reemplazar', $opciones);
$dryRun = array_key_exists('dry-run', $opciones);

if ($archivo === '' || !is_file(BASE_PATH . '/' . ltrim($archivo, '/'))) {
    $ruta = $archivo;
    if (!is_file($ruta)) {
        fwrite(STDERR, "No existe el archivo: {$archivo}" . PHP_EOL);
        exit(1);
    }
} else {
    $ruta = BASE_PATH . '/' . ltrim($archivo, '/');
}

$pdo = Database::pdo();
$existe = $pdo->prepare('SELECT id FROM corpus_ia WHERE hash = ? LIMIT 1');
$insertar = $pdo->prepare(
    "INSERT INTO corpus_ia
        (tipo, titulo, texto, fuente_nombre, pagina, chunk_idx, hash, activo, tokens)
     VALUES ('guia', ?, ?, ?, ?, ?, ?, 1, ?)"
);

if ($reemplazar) {
    if ($dryRun) {
        $st = $pdo->prepare('SELECT COUNT(*) FROM corpus_ia WHERE fuente_nombre = ? AND usuario_id IS NULL AND documento_id IS NULL');
        $st->execute([$fuente]);
        echo 'Dry run: se borrarían ' . (int) $st->fetchColumn() . " fragmentos de {$fuente}." . PHP_EOL;
    } else {
        $pdo->prepare('DELETE FROM corpus_ia WHERE fuente_nombre = ? AND usuario_id IS NULL AND documento_id IS NULL')
            ->execute([$fuente]);
        echo "Fragmentos anteriores de la fuente eliminados." . PHP_EOL;
    }
}

$paginas = 0;
$chunks = 0;
$nuevos = 0;
$existentes = 0;
$vacios = 0;
$inicio = microtime(true);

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
        $paginas++;
        if (mb_strlen($texto) < 40) {
            $vacios++;
            continue;
        }

        $fragmentos = Fragmentador::fragmentar($texto, 1200, 150);
        foreach ($fragmentos as $indice => $fragmento) {
            $chunks++;
            if ($chunks % 200 === 0) {
                echo "… {$paginas} páginas, {$chunks} fragmentos" . PHP_EOL;
            }
            $hash = hash('sha256', 'imp|' . $fuente . '|' . $pagina . '|' . $indice . '|' . $fragmento);
            $existe->execute([$hash]);
            if ($existe->fetch()) {
                $existentes++;
                continue;
            }
            if ($dryRun) {
                $nuevos++;
                continue;
            }
            $titulo = mb_substr($tituloBase . ' — pág. ' . $pagina, 0, 190);
            $insertar->execute([
                $titulo,
                $fragmento,
                $fuente,
                $pagina,
                $indice,
                $hash,
                (int) ceil(mb_strlen($fragmento) / 4),
            ]);
            $nuevos++;
        }
    }
    fclose($manejador);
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
echo "Importación " . ($dryRun ? '(dry run) ' : '') . "lista en {$segundos}s." . PHP_EOL;
echo "Páginas: {$paginas} · vacías: {$vacios} · fragmentos: {$chunks} · nuevos: {$nuevos} · ya existían: {$existentes}" . PHP_EOL;
echo "Fuente: {$fuente}" . PHP_EOL;
