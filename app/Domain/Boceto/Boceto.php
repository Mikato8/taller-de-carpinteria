<?php

declare(strict_types=1);

namespace App\Domain\Boceto;

use App\Core\Database;
use InvalidArgumentException;
use RuntimeException;

final class Boceto
{
    private const MAX_BYTES = 15 * 1024 * 1024;
    private const EXTENSIONES = ['jpg', 'jpeg', 'png', 'webp'];
    private const MIMES = [
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'webp' => 'image/webp',
    ];

    /**
     * Guarda la foto y crea el boceto en borrador.
     *
     * @param array{name?:string,type?:string,tmp_name?:string,error?:int,size?:int} $archivo
     * @return array<string,mixed>
     */
    public static function subirImagen(int $usuarioId, array $archivo): array
    {
        $error = (int) ($archivo['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error !== UPLOAD_ERR_OK) {
            throw new InvalidArgumentException($error === UPLOAD_ERR_NO_FILE
                ? 'Selecciona una foto.'
                : 'No se pudo subir la foto.');
        }

        $tmp = (string) ($archivo['tmp_name'] ?? '');
        $bytes = (int) ($archivo['size'] ?? 0);
        $nombre = trim((string) ($archivo['name'] ?? ''));
        if ($tmp === '' || !is_uploaded_file($tmp) || $nombre === '') {
            throw new InvalidArgumentException('La foto no llegó completa. Intenta de nuevo.');
        }
        if ($bytes <= 0 || $bytes > self::MAX_BYTES) {
            throw new InvalidArgumentException('La foto debe pesar entre 1 byte y 15 MB.');
        }

        $extension = strtolower(pathinfo($nombre, PATHINFO_EXTENSION));
        if (!in_array($extension, self::EXTENSIONES, true)) {
            throw new InvalidArgumentException('Formato no soportado. Usa JPG, PNG o WebP.');
        }

        $info = @getimagesize($tmp);
        if (!is_array($info) || $info[0] < 100 || $info[1] < 100) {
            throw new InvalidArgumentException('La imagen no es válida o es demasiado pequeña.');
        }
        if ($info[0] > 12000 || $info[1] > 12000) {
            throw new InvalidArgumentException('La imagen es demasiado grande en píxeles (máximo 12000).');
        }

        $hash = hash_file('sha256', $tmp);
        $directorio = BASE_PATH . '/storage/bocetos/' . $usuarioId;
        if (!is_dir($directorio) && !mkdir($directorio, 0775, true) && !is_dir($directorio)) {
            throw new RuntimeException('No se pudo preparar la carpeta de bocetos.');
        }
        $rutaRelativa = 'bocetos/' . $usuarioId . '/' . $hash . '.' . $extension;
        $rutaAbsoluta = BASE_PATH . '/storage/' . $rutaRelativa;
        if (!move_uploaded_file($tmp, $rutaAbsoluta)) {
            throw new RuntimeException('No se pudo guardar la foto.');
        }

        $pdo = Database::pdo();
        try {
            $pdo->prepare(
                "INSERT INTO bocetos (usuario_id, nombre, imagen_ruta, imagen_mime, ancho_px, alto_px)
                 VALUES (?, 'Boceto sin título', ?, ?, ?, ?)"
            )->execute([
                $usuarioId,
                $rutaRelativa,
                self::MIMES[$extension],
                (int) $info[0],
                (int) $info[1],
            ]);
            $id = Database::ultimoId($pdo);
        } catch (\Throwable $e) {
            @unlink($rutaAbsoluta);
            throw $e;
        }

        return [
            'id' => $id,
            'nombre' => 'Boceto sin título',
            'ancho_px' => (int) $info[0],
            'alto_px' => (int) $info[1],
            'imagen_url' => '/api/v1/bocetos/' . $id . '/imagen',
        ];
    }

    /**
     * @param array<string,mixed> $datos
     * @return array<string,mixed>
     */
    public static function guardar(int $usuarioId, int $bocetoId, array $datos): array
    {
        $pdo = Database::pdo();
        $st = $pdo->prepare('SELECT id, nombre FROM bocetos WHERE id = ? AND usuario_id = ? LIMIT 1');
        $st->execute([$bocetoId, $usuarioId]);
        $boceto = $st->fetch();
        if (!$boceto) {
            throw new InvalidArgumentException('Ese boceto no existe o no te pertenece.');
        }

        $nombre = trim((string) ($datos['nombre'] ?? ''));
        if ($nombre === '') {
            $nombre = (string) $boceto['nombre'];
        }
        if (mb_strlen($nombre) > 160) {
            throw new InvalidArgumentException('El nombre es demasiado largo (máximo 160).');
        }

        $calibracion = self::normalizarCalibracion($datos['calibracion'] ?? null);
        $trazos = self::normalizarTrazos($datos['trazos'] ?? []);
        $espacio = self::normalizarEspacio($datos['espacio'] ?? null);
        $json = static fn (mixed $v): string => json_encode($v, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        $pdo->prepare(
            'UPDATE bocetos
             SET nombre = ?, calibracion_json = ?, trazos_json = ?, espacio_json = ?,
                 actualizado_en = CURRENT_TIMESTAMP(3)
             WHERE id = ? AND usuario_id = ?'
        )->execute([
            $nombre,
            $calibracion === null ? null : $json($calibracion),
            $json($trazos),
            $espacio === null ? null : $json($espacio),
            $bocetoId,
            $usuarioId,
        ]);

        return self::cargar($usuarioId, $bocetoId) ?? [];
    }

    /** @return array<string,mixed>|null */
    public static function cargar(int $usuarioId, int $bocetoId): ?array
    {
        $st = Database::pdo()->prepare(
            'SELECT id, nombre, imagen_mime, ancho_px, alto_px, calibracion_json, trazos_json,
                    espacio_json, creado_en, actualizado_en
             FROM bocetos WHERE id = ? AND usuario_id = ? LIMIT 1'
        );
        $st->execute([$bocetoId, $usuarioId]);
        $fila = $st->fetch();
        if (!$fila) {
            return null;
        }

        return [
            'id' => (int) $fila['id'],
            'nombre' => (string) $fila['nombre'],
            'ancho_px' => (int) $fila['ancho_px'],
            'alto_px' => (int) $fila['alto_px'],
            'imagen_url' => '/api/v1/bocetos/' . (int) $fila['id'] . '/imagen',
            'calibracion' => self::decodificar($fila['calibracion_json']),
            'trazos' => self::decodificar($fila['trazos_json']) ?? [],
            'espacio' => self::decodificar($fila['espacio_json']),
            'creado_en' => (string) $fila['creado_en'],
            'actualizado_en' => (string) $fila['actualizado_en'],
        ];
    }

    /** @return list<array<string,mixed>> */
    public static function listar(int $usuarioId): array
    {
        $st = Database::pdo()->prepare(
            'SELECT id, nombre, ancho_px, alto_px, trazos_json, actualizado_en
             FROM bocetos WHERE usuario_id = ? ORDER BY actualizado_en DESC, id DESC'
        );
        $st->execute([$usuarioId]);
        $filas = $st->fetchAll();
        return array_map(static function (array $f): array {
            $trazos = json_decode((string) $f['trazos_json'], true);
            return [
                'id' => (int) $f['id'],
                'nombre' => (string) $f['nombre'],
                'ancho_px' => (int) $f['ancho_px'],
                'alto_px' => (int) $f['alto_px'],
                'trazos' => is_array($trazos) ? count($trazos) : 0,
                'actualizado_en' => (string) $f['actualizado_en'],
            ];
        }, $filas);
    }

    public static function eliminar(int $usuarioId, int $bocetoId): void
    {
        $pdo = Database::pdo();
        $st = $pdo->prepare('SELECT id, imagen_ruta FROM bocetos WHERE id = ? AND usuario_id = ? LIMIT 1');
        $st->execute([$bocetoId, $usuarioId]);
        $fila = $st->fetch();
        if (!$fila) {
            throw new InvalidArgumentException('Ese boceto no existe o no te pertenece.');
        }

        $pdo->prepare('DELETE FROM bocetos WHERE id = ? AND usuario_id = ?')->execute([$bocetoId, $usuarioId]);
        $ruta = BASE_PATH . '/storage/' . (string) $fila['imagen_ruta'];
        if (is_file($ruta)) {
            @unlink($ruta);
        }
    }

    /** @return array{ruta:string,mime:string}|null */
    public static function imagen(int $usuarioId, int $bocetoId): ?array
    {
        $st = Database::pdo()->prepare('SELECT imagen_ruta, imagen_mime FROM bocetos WHERE id = ? AND usuario_id = ? LIMIT 1');
        $st->execute([$bocetoId, $usuarioId]);
        $fila = $st->fetch();
        if (!$fila || !is_string($fila['imagen_ruta'])) {
            return null;
        }
        $ruta = BASE_PATH . '/storage/' . $fila['imagen_ruta'];
        if (!is_file($ruta)) {
            return null;
        }
        return ['ruta' => $ruta, 'mime' => (string) $fila['imagen_mime']];
    }

    /** @return array<string,mixed>|null */
    private static function normalizarCalibracion(mixed $valor): ?array
    {
        if (!is_array($valor) || !isset($valor['p1'], $valor['p2'], $valor['mm'])) {
            return null;
        }
        $p1 = self::punto($valor['p1']);
        $p2 = self::punto($valor['p2']);
        $mm = self::numero($valor['mm']);
        if ($p1 === null || $p2 === null || $mm === null || $mm <= 0) {
            return null;
        }
        $distancia = hypot($p2['x'] - $p1['x'], $p2['y'] - $p1['y']);
        if ($distancia < 2) {
            return null;
        }
        return [
            'p1' => $p1,
            'p2' => $p2,
            'mm' => round($mm, 2),
            'mm_por_px' => round($mm / $distancia, 6),
        ];
    }

    /** @return list<array<string,mixed>> */
    private static function normalizarTrazos(mixed $valor): array
    {
        if (!is_array($valor)) {
            return [];
        }
        $trazos = [];
        foreach (array_slice($valor, 0, 300) as $trazo) {
            if (!is_array($trazo)) {
                continue;
            }
            $tipo = (string) ($trazo['tipo'] ?? '');
            $etiqueta = mb_substr(trim((string) ($trazo['etiqueta'] ?? '')), 0, 80);
            if ($tipo === 'rect') {
                $x = self::numero($trazo['x_mm'] ?? null);
                $y = self::numero($trazo['y_mm'] ?? null);
                $w = self::numero($trazo['w_mm'] ?? null);
                $h = self::numero($trazo['h_mm'] ?? null);
                if ($x === null || $y === null || $w === null || $h === null || $w <= 0 || $h <= 0) {
                    continue;
                }
                $trazos[] = ['tipo' => 'rect', 'x_mm' => round($x, 2), 'y_mm' => round($y, 2), 'w_mm' => round($w, 2), 'h_mm' => round($h, 2), 'etiqueta' => $etiqueta];
            } elseif ($tipo === 'linea') {
                $x1 = self::numero($trazo['x1_mm'] ?? null);
                $y1 = self::numero($trazo['y1_mm'] ?? null);
                $x2 = self::numero($trazo['x2_mm'] ?? null);
                $y2 = self::numero($trazo['y2_mm'] ?? null);
                if ($x1 === null || $y1 === null || $x2 === null || $y2 === null) {
                    continue;
                }
                $largo = hypot($x2 - $x1, $y2 - $y1);
                if ($largo < 1) {
                    continue;
                }
                $trazos[] = ['tipo' => 'linea', 'x1_mm' => round($x1, 2), 'y1_mm' => round($y1, 2), 'x2_mm' => round($x2, 2), 'y2_mm' => round($y2, 2), 'largo_mm' => round($largo, 2), 'etiqueta' => $etiqueta];
            }
        }
        return $trazos;
    }

    /** @return array<string,float>|null */
    private static function normalizarEspacio(mixed $valor): ?array
    {
        if (!is_array($valor)) {
            return null;
        }
        $ancho = self::numero($valor['ancho_mm'] ?? null);
        $alto = self::numero($valor['alto_mm'] ?? null);
        $fondo = self::numero($valor['fondo_mm'] ?? null);
        if ($ancho === null || $alto === null || $fondo === null) {
            return null;
        }
        if ($ancho <= 0 || $alto <= 0 || $fondo <= 0) {
            return null;
        }
        return ['ancho_mm' => round($ancho, 2), 'alto_mm' => round($alto, 2), 'fondo_mm' => round($fondo, 2)];
    }

    /** @return array{x:float,y:float}|null */
    private static function punto(mixed $valor): ?array
    {
        if (!is_array($valor)) {
            return null;
        }
        $x = self::numero($valor['x'] ?? null);
        $y = self::numero($valor['y'] ?? null);
        return $x === null || $y === null ? null : ['x' => round($x, 2), 'y' => round($y, 2)];
    }

    private static function numero(mixed $valor): ?float
    {
        if (!is_numeric($valor)) {
            return null;
        }
        $numero = (float) $valor;
        return is_finite($numero) ? $numero : null;
    }

    /** @return array<string,mixed>|null */
    private static function decodificar(mixed $json): ?array
    {
        if (!is_string($json) || $json === '') {
            return null;
        }
        $datos = json_decode($json, true);
        return is_array($datos) ? $datos : null;
    }
}
