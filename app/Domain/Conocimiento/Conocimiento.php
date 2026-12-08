<?php

declare(strict_types=1);

namespace App\Domain\Conocimiento;

use App\Core\Database;
use App\Domain\Biblioteca\Asistente;

final class Conocimiento
{
    /**
     * Búsqueda pública en el corpus global. Devuelve fragmentos con cita.
     * @return list<array{documento:string,pagina:int|null,texto:string}>
     */
    public static function buscar(string $consulta, int $limite = 8): array
    {
        $consulta = trim($consulta);
        if ($consulta === '') {
            return [];
        }
        $paquete = Asistente::consultar(null, $consulta);
        $resultados = [];
        foreach (array_slice($paquete['resultados'] ?? [], 0, max(1, min(12, $limite))) as $r) {
            $resultados[] = [
                'documento' => (string) ($r['documento'] ?? 'Fuente'),
                'pagina' => isset($r['pagina']) ? (int) $r['pagina'] : null,
                'texto' => (string) ($r['texto'] ?? ''),
            ];
        }
        return $resultados;
    }

    /**
     * @return list<array<string,mixed>>
     */
    public static function dimensiones(string $consulta = '', string $tipo = '', int $limite = 120): array
    {
        $pdo = Database::pdo();
        $driver = (string) $pdo->getAttribute(\PDO::ATTR_DRIVER_NAME);
        $like = $driver === 'pgsql' ? 'ILIKE' : 'LIKE';
        $where = [];
        $params = [];
        if ($consulta !== '') {
            $where[] = '(contexto ' . $like . ' ? OR fuente_nombre ' . $like . ' ?)';
            $params[] = '%' . $consulta . '%';
            $params[] = '%' . $consulta . '%';
        }
        if ($tipo !== '') {
            $where[] = 'tipo = ?';
            $params[] = $tipo;
        }
        $sql = 'SELECT id, fuente_nombre, pagina, unidad, valor_original, valor_mm, tipo, contexto, confianza
                FROM corpus_dimensiones';
        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY id DESC LIMIT ' . max(1, min(300, $limite));
        $st = $pdo->prepare($sql);
        $st->execute($params);
        return $st->fetchAll();
    }

    /**
     * @param list<int> $ids
     * @return list<array<string,mixed>>
     */
    public static function dimensionesPorIds(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static fn (int $id): bool => $id > 0)));
        if ($ids === []) {
            return [];
        }
        $marcadores = implode(',', array_fill(0, count($ids), '?'));
        $st = Database::pdo()->prepare(
            "SELECT id, fuente_nombre, pagina, unidad, valor_original, valor_mm, tipo, contexto, confianza
             FROM corpus_dimensiones WHERE id IN ({$marcadores}) ORDER BY id"
        );
        $st->execute($ids);
        return $st->fetchAll();
    }

    /** @return list<array<string,mixed>> */
    public static function piezas(string $consulta = '', int $limite = 150): array
    {
        $pdo = Database::pdo();
        $driver = (string) $pdo->getAttribute(\PDO::ATTR_DRIVER_NAME);
        $like = $driver === 'pgsql' ? 'ILIKE' : 'LIKE';
        $sql = 'SELECT id, fuente_nombre, pagina, nombre, cantidad, largo_mm, ancho_mm, espesor_mm, confianza, contexto
                FROM corpus_piezas';
        $params = [];
        if ($consulta !== '') {
            $sql .= ' WHERE nombre ' . $like . ' ? OR fuente_nombre ' . $like . ' ? OR contexto ' . $like . ' ?';
            $params = ['%' . $consulta . '%', '%' . $consulta . '%', '%' . $consulta . '%'];
        }
        $sql .= ' ORDER BY id DESC LIMIT ' . max(1, min(250, $limite));
        $st = $pdo->prepare($sql);
        $st->execute($params);
        return $st->fetchAll();
    }

    /** @param list<int> $ids @return list<array<string,mixed>> */
    public static function piezasPorIds(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static fn (int $id): bool => $id > 0)));
        if ($ids === []) return [];
        $marcadores = implode(',', array_fill(0, count($ids), '?'));
        $st = Database::pdo()->prepare(
            "SELECT id, fuente_nombre, pagina, nombre, cantidad, largo_mm, ancho_mm, espesor_mm, confianza, contexto
             FROM corpus_piezas WHERE id IN ({$marcadores}) ORDER BY id"
        );
        $st->execute($ids);
        return $st->fetchAll();
    }

    /** @return array{dimensiones:int,fuentes:int,numericas:int,planos:int,corpus:int} */
    public static function estadisticas(): array
    {
        $pdo = Database::pdo();
        $driver = (string) $pdo->getAttribute(\PDO::ATTR_DRIVER_NAME);
        if ($driver === 'pgsql') {
            $numericas = $pdo->query("SELECT COUNT(*) FROM corpus_ia WHERE texto ~* '[0-9]+([.,][0-9]+)?[[:space:]]*(cm|mm|pulgadas?)\\M'")->fetchColumn();
            $planos = $pdo->query("SELECT COUNT(*) FROM corpus_ia WHERE texto ~* '\\m(plano|planos|despiece|alzado|lista de corte)\\M'")->fetchColumn();
        } else {
            $numericas = $pdo->query("SELECT COUNT(*) FROM corpus_ia WHERE LOWER(texto) REGEXP '[0-9]+([.,][0-9]+)?[[:space:]]*(cm|mm|pulgadas?)'")->fetchColumn();
            $planos = $pdo->query("SELECT COUNT(*) FROM corpus_ia WHERE LOWER(texto) REGEXP '(plano|planos|despiece|alzado|lista de corte)'")->fetchColumn();
        }
        return [
            'dimensiones' => (int) $pdo->query('SELECT COUNT(*) FROM corpus_dimensiones')->fetchColumn(),
            'fuentes' => (int) $pdo->query('SELECT COUNT(DISTINCT fuente_nombre) FROM corpus_dimensiones')->fetchColumn(),
            'numericas' => (int) $numericas,
            'planos' => (int) $planos,
            'corpus' => (int) $pdo->query('SELECT COUNT(*) FROM corpus_ia')->fetchColumn(),
        ];
    }
}
