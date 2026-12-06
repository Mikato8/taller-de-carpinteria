<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use InvalidArgumentException;
use Throwable;

final class DisenoRepository
{
    /**
     * Guarda (o versiona) un diseño del usuario.
     * @param array<string,mixed> $spec
     * @param array<string,mixed> $paquete paneles, corte, costos, avisos, metricas, ensamble
     * @return array{id:int,version:int}
     */
    public static function guardar(int $usuarioId, string $nombre, array $spec, array $paquete, ?int $disenoId = null): array
    {
        $pdo = Database::pdo();
        $pdo->beginTransaction();

        try {
            $proyectoId = self::proyecto($usuarioId, $spec);
            $hash = hash(
                'sha256',
                json_encode($spec, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . '|kernel=' . config('kernel')
            );
            $json = static fn (mixed $valor): string => json_encode(
                $valor,
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
            );

            if ($disenoId !== null) {
                $st = $pdo->prepare(
                    'SELECT id, version_actual FROM disenos WHERE id = ? AND usuario_id = ? FOR UPDATE'
                );
                $st->execute([$disenoId, $usuarioId]);
                $fila = $st->fetch();
                if (!$fila) {
                    throw new InvalidArgumentException('Ese diseño no existe o no te pertenece.');
                }
                $version = (int) $fila['version_actual'] + 1;

                $pdo->prepare(
                    "UPDATE disenos
                     SET nombre = ?, spec_json = ?, version_actual = ?, hash_actual = ?,
                         estado = 'calculado', ultima_generacion = CURRENT_TIMESTAMP(3), actualizado_en = CURRENT_TIMESTAMP(3)
                     WHERE id = ? AND usuario_id = ?"
                )->execute([$nombre, $json($spec), $version, $hash, $disenoId, $usuarioId]);
            } else {
                $version = 1;
                $pdo->prepare(
                    "INSERT INTO disenos
                        (proyecto_id, usuario_id, nombre, tipo_mueble, plantilla_clave, spec_json,
                         kernel_version, estado, version_actual, hash_actual, ultima_generacion)
                     VALUES (?, ?, ?, ?, ?, ?, ?, 'calculado', ?, ?, CURRENT_TIMESTAMP(3))"
                )->execute([
                    $proyectoId,
                    $usuarioId,
                    $nombre,
                    (string) $spec['tipo'],
                    (string) $spec['tipo'],
                    $json($spec),
                    (string) config('kernel'),
                    1,
                    $hash,
                ]);
                $disenoId = Database::ultimoId($pdo);
            }

            $pdo->prepare(
                "INSERT INTO diseno_versiones
                    (diseno_id, version, etiqueta, spec_json, paneles_json, plan_corte_json,
                     costos_json, ensamble_json, metricas_json, kernel_version, hash, motivo, creado_por)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'manual', ?)"
            )->execute([
                $disenoId,
                $version,
                'Guardado desde el diseñador',
                $json($spec),
                $json($paquete['paneles']),
                $json($paquete['corte']),
                $json($paquete['costos']),
                $json($paquete['ensamble']),
                $json($paquete['metricas']),
                (string) config('kernel'),
                $hash,
                $usuarioId,
            ]);

            $pdo->commit();
            return ['id' => (int) $disenoId, 'version' => $version];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /** @return list<array<string,mixed>> */
    public static function listar(int $usuarioId): array
    {
        $st = Database::pdo()->prepare(
            "SELECT d.id, d.nombre, d.tipo_mueble, d.version_actual, d.actualizado_en, d.estado
             FROM disenos d
             WHERE d.usuario_id = ? AND d.estado <> 'archivado'
             ORDER BY d.actualizado_en DESC
             LIMIT 100"
        );
        $st->execute([$usuarioId]);
        return $st->fetchAll();
    }

    /** @return array<string,mixed>|null */
    public static function cargar(int $usuarioId, int $disenoId): ?array
    {
        $st = Database::pdo()->prepare(
            'SELECT id, nombre, spec_json, version_actual, actualizado_en
             FROM disenos WHERE id = ? AND usuario_id = ? LIMIT 1'
        );
        $st->execute([$disenoId, $usuarioId]);
        $fila = $st->fetch();
        if (!$fila) {
            return null;
        }

        $fila['id'] = (int) $fila['id'];
        $fila['version_actual'] = (int) $fila['version_actual'];
        $fila['spec'] = json_decode((string) $fila['spec_json'], true) ?: null;
        unset($fila['spec_json']);
        return $fila;
    }

    private static function proyecto(int $usuarioId, array $spec): int
    {
        $pdo = Database::pdo();
        $st = $pdo->prepare(
            "SELECT id FROM proyectos WHERE usuario_id = ? AND estado = 'activo' ORDER BY id LIMIT 1"
        );
        $st->execute([$usuarioId]);
        $id = $st->fetchColumn();
        if ($id !== false) {
            return (int) $id;
        }

        $pdo->prepare(
            'INSERT INTO proyectos (usuario_id, nombre, tipo_espacio, espacio_json)
             VALUES (?, ?, ?, ?)'
        )->execute([
            $usuarioId,
            'Mis proyectos',
            'interior',
            json_encode($spec['espacio'] ?? [], JSON_UNESCAPED_UNICODE),
        ]);

        return Database::ultimoId($pdo);
    }
}
