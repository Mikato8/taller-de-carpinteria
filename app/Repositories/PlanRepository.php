<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Domain\Planos\PlanEngine;
use InvalidArgumentException;
use RuntimeException;

final class PlanRepository
{
    /** @return list<array<string,mixed>> */
    public static function listar(int $usuarioId): array
    {
        $st = Database::pdo()->prepare(
            'SELECT id, clave, nombre, categoria, publico, actualizado_en
             FROM planes WHERE usuario_id = ?
             ORDER BY actualizado_en DESC, id DESC'
        );
        $st->execute([$usuarioId]);
        return $st->fetchAll();
    }

    /** @return list<array<string,mixed>> */
    public static function publicos(int $limite = 8): array
    {
        $limite = max(1, min(24, $limite));
        $st = Database::pdo()->query(
            "SELECT id, clave, nombre, categoria, descripcion, actualizado_en
             FROM planes WHERE publico = 1
             ORDER BY actualizado_en DESC, id DESC
             LIMIT {$limite}"
        );
        return $st->fetchAll();
    }

    /** @return array<string,mixed>|null */
    public static function cargar(int $usuarioId, int $id): ?array
    {
        $st = Database::pdo()->prepare(
            'SELECT id, clave, nombre, categoria, descripcion, definicion_json, publico, actualizado_en
             FROM planes WHERE id = ? AND usuario_id = ? LIMIT 1'
        );
        $st->execute([$id, $usuarioId]);
        $fila = $st->fetch();
        return $fila === false ? null : self::formatear($fila);
    }

    /** @return array<string,mixed>|null */
    public static function porClave(string $clave, int $usuarioId = 0): ?array
    {
        $st = Database::pdo()->prepare(
            'SELECT id, clave, nombre, categoria, descripcion, definicion_json, publico, actualizado_en
             FROM planes
             WHERE clave = ? AND (publico = 1 OR usuario_id = ?)
             ORDER BY publico DESC, id DESC LIMIT 1'
        );
        $st->execute([$clave, $usuarioId]);
        $fila = $st->fetch();
        return $fila === false ? null : self::formatear($fila);
    }

    /**
     * @param array<string,mixed> $definicion
     * @return array{id:int,clave:string}
     */
    public static function guardar(int $usuarioId, ?int $id, array $definicion, bool $publico): array
    {
        $plan = PlanEngine::validar($definicion);
        try {
            PlanEngine::calcular($plan);
        } catch (InvalidArgumentException $e) {
            throw new InvalidArgumentException('El plano tiene un error de fórmula o medida: ' . $e->getMessage());
        }
        $pdo = Database::pdo();

        $duplicado = $pdo->prepare('SELECT id FROM planes WHERE usuario_id = ? AND clave = ? AND id <> ? LIMIT 1');
        $duplicado->execute([$usuarioId, $plan['clave'], $id ?? 0]);
        if ($duplicado->fetch()) {
            throw new InvalidArgumentException('Ya tienes un plano con esa clave. Cambia la clave.');
        }

        $json = json_encode($plan, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        if ($id !== null) {
            $st = $pdo->prepare('SELECT id FROM planes WHERE id = ? AND usuario_id = ? LIMIT 1');
            $st->execute([$id, $usuarioId]);
            if (!$st->fetch()) {
                throw new InvalidArgumentException('Ese plano no existe o no te pertenece.');
            }
            $pdo->prepare(
                'UPDATE planes SET clave = ?, nombre = ?, categoria = ?, descripcion = ?,
                    definicion_json = ?, publico = ?, actualizado_en = CURRENT_TIMESTAMP(3)
                 WHERE id = ? AND usuario_id = ?'
            )->execute([
                $plan['clave'], $plan['nombre'], $plan['categoria'], $plan['descripcion'],
                $json, $publico ? 1 : 0, $id, $usuarioId,
            ]);
            return ['id' => $id, 'clave' => $plan['clave']];
        }

        $pdo->prepare(
            'INSERT INTO planes (usuario_id, clave, nombre, categoria, descripcion, definicion_json, publico)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            $usuarioId, $plan['clave'], $plan['nombre'], $plan['categoria'], $plan['descripcion'],
            $json, $publico ? 1 : 0,
        ]);
        return ['id' => Database::ultimoId($pdo), 'clave' => $plan['clave']];
    }

    public static function eliminar(int $usuarioId, int $id): void
    {
        $pdo = Database::pdo();
        $st = $pdo->prepare('SELECT id FROM planes WHERE id = ? AND usuario_id = ? LIMIT 1');
        $st->execute([$id, $usuarioId]);
        if (!$st->fetch()) {
            throw new InvalidArgumentException('Ese plano no existe o no te pertenece.');
        }
        $pdo->prepare('DELETE FROM planes WHERE id = ? AND usuario_id = ?')->execute([$id, $usuarioId]);
    }

    /** @param array<string,mixed> $fila @return array<string,mixed> */
    private static function formatear(array $fila): array
    {
        $definicion = json_decode((string) $fila['definicion_json'], true);
        if (!is_array($definicion)) {
            throw new RuntimeException('El plano guardado está dañado.');
        }
        return [
            'id' => (int) $fila['id'],
            'clave' => (string) $fila['clave'],
            'nombre' => (string) $fila['nombre'],
            'categoria' => (string) $fila['categoria'],
            'descripcion' => (string) ($fila['descripcion'] ?? ''),
            'publico' => (int) $fila['publico'] === 1,
            'actualizado_en' => (string) $fila['actualizado_en'],
            'definicion' => $definicion,
        ];
    }
}
