<?php

declare(strict_types=1);

namespace App\Domain\Biblioteca;

use App\Core\Database;
use InvalidArgumentException;
use RuntimeException;

final class Biblioteca
{
    private const MAX_BYTES = 20 * 1024 * 1024;
    private const EXTENSIONES = ['pdf', 'txt', 'md', 'docx'];

    /**
     * Procesa un archivo subido ($_FILES['archivo']) y lo indexa para el RAG.
     *
     * @param array{name?:string,type?:string,tmp_name?:string,error?:int,size?:int} $archivo
     * @return array{id:int,nombre:string,fragmentos:int,paginas:int,duplicado:bool}
     */
    public static function subir(int $usuarioId, array $archivo): array
    {
        $error = (int) ($archivo['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error !== UPLOAD_ERR_OK) {
            $mensaje = match ($error) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'El archivo supera el límite del servidor (20 MB).',
                UPLOAD_ERR_NO_FILE => 'Selecciona un archivo.',
                default => 'No se pudo subir el archivo.',
            };
            throw new InvalidArgumentException($mensaje);
        }

        $nombreOriginal = trim((string) ($archivo['name'] ?? ''));
        $tmp = (string) ($archivo['tmp_name'] ?? '');
        $bytes = (int) ($archivo['size'] ?? 0);
        if ($nombreOriginal === '' || $tmp === '' || !is_uploaded_file($tmp)) {
            throw new InvalidArgumentException('El archivo no llegó completo. Intenta de nuevo.');
        }
        if ($bytes <= 0 || $bytes > self::MAX_BYTES) {
            throw new InvalidArgumentException('El archivo debe pesar entre 1 byte y 20 MB.');
        }

        $extension = strtolower(pathinfo($nombreOriginal, PATHINFO_EXTENSION));
        if (!in_array($extension, self::EXTENSIONES, true)) {
            throw new InvalidArgumentException('Formato no soportado. Usa PDF, TXT, MD o DOCX.');
        }

        $hash = hash_file('sha256', $tmp);
        if (!is_string($hash) || strlen($hash) !== 64) {
            throw new RuntimeException('No se pudo verificar el archivo.');
        }

        $pdo = Database::pdo();
        $existente = $pdo->prepare(
            'SELECT id, nombre, paginas, fragmentos FROM biblioteca_documentos WHERE usuario_id = ? AND hash = ? LIMIT 1'
        );
        $existente->execute([$usuarioId, $hash]);
        $fila = $existente->fetch();
        if ($fila) {
            return [
                'id' => (int) $fila['id'],
                'nombre' => (string) $fila['nombre'],
                'fragmentos' => (int) $fila['fragmentos'],
                'paginas' => (int) $fila['paginas'],
                'duplicado' => true,
            ];
        }

        $directorio = BASE_PATH . '/storage/biblioteca/' . $usuarioId;
        if (!is_dir($directorio) && !mkdir($directorio, 0775, true) && !is_dir($directorio)) {
            throw new RuntimeException('No se pudo preparar la carpeta de biblioteca.');
        }

        $rutaRelativa = 'biblioteca/' . $usuarioId . '/' . $hash . '.' . $extension;
        $rutaAbsoluta = BASE_PATH . '/storage/' . $rutaRelativa;
        if (!move_uploaded_file($tmp, $rutaAbsoluta)) {
            throw new RuntimeException('No se pudo guardar el archivo en el servidor.');
        }

        try {
            $extraido = Extractor::extraer($rutaAbsoluta, $extension);
            $titulo = self::tituloDesdeNombre($nombreOriginal);

            $pdo->beginTransaction();
            $pdo->prepare(
                "INSERT INTO biblioteca_documentos
                    (usuario_id, nombre, ruta, mime, bytes, hash, paginas, fragmentos, estado)
                 VALUES (?, ?, ?, ?, ?, ?, ?, 0, 'procesando')"
            )->execute([
                $usuarioId,
                $nombreOriginal,
                $rutaRelativa,
                (string) ($archivo['type'] ?? 'application/octet-stream'),
                $bytes,
                $hash,
                $extraido['paginas'],
            ]);
            $documentoId = Database::ultimoId($pdo);

            $insertar = $pdo->prepare(
                "INSERT INTO corpus_ia
                    (tipo, titulo, texto, usuario_id, documento_id, pagina, chunk_idx,
                     fuente_nombre, hash, activo, tokens)
                 VALUES ('guia', ?, ?, ?, ?, ?, ?, ?, ?, 1, ?)"
            );

            $fragmentos = 0;
            foreach ($extraido['textos'] as $bloque) {
                foreach (Fragmentador::fragmentar($bloque['texto']) as $indice => $fragmento) {
                    $fragmentos++;
                    $insertar->execute([
                        $titulo,
                        $fragmento,
                        $usuarioId,
                        $documentoId,
                        $bloque['pagina'],
                        $indice,
                        $nombreOriginal,
                        hash('sha256', $hash . '|' . $bloque['pagina'] . '|' . $indice . '|' . $fragmento),
                        (int) ceil(mb_strlen($fragmento) / 4),
                    ]);
                }
            }

            $pdo->prepare(
                "UPDATE biblioteca_documentos SET estado = 'listo', fragmentos = ? WHERE id = ?"
            )->execute([$fragmentos, $documentoId]);
            $pdo->commit();

            return [
                'id' => $documentoId,
                'nombre' => $nombreOriginal,
                'fragmentos' => $fragmentos,
                'paginas' => $extraido['paginas'],
                'duplicado' => false,
            ];
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            @unlink($rutaAbsoluta);
            throw $e;
        }
    }

    /** @return list<array<string,mixed>> */
    public static function documentos(int $usuarioId): array
    {
        $st = Database::pdo()->prepare(
            'SELECT id, nombre, bytes, paginas, fragmentos, estado, creado_en
             FROM biblioteca_documentos
             WHERE usuario_id = ?
             ORDER BY creado_en DESC, id DESC'
        );
        $st->execute([$usuarioId]);
        return $st->fetchAll();
    }

    public static function eliminar(int $usuarioId, int $documentoId): void
    {
        $pdo = Database::pdo();
        $st = $pdo->prepare('SELECT id, ruta FROM biblioteca_documentos WHERE id = ? AND usuario_id = ? LIMIT 1');
        $st->execute([$documentoId, $usuarioId]);
        $fila = $st->fetch();
        if (!$fila) {
            throw new InvalidArgumentException('Ese documento no existe o no te pertenece.');
        }

        $pdo->beginTransaction();
        try {
            $pdo->prepare('DELETE FROM corpus_ia WHERE documento_id = ? AND usuario_id = ?')->execute([$documentoId, $usuarioId]);
            $pdo->prepare('DELETE FROM biblioteca_documentos WHERE id = ? AND usuario_id = ?')->execute([$documentoId, $usuarioId]);
            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        $ruta = BASE_PATH . '/storage/' . (string) $fila['ruta'];
        if (is_file($ruta)) {
            @unlink($ruta);
        }
    }

    private static function tituloDesdeNombre(string $nombre): string
    {
        $titulo = trim((string) pathinfo($nombre, PATHINFO_FILENAME));
        $titulo = $titulo === '' ? 'Documento' : $titulo;
        return mb_substr($titulo, 0, 190);
    }
}
