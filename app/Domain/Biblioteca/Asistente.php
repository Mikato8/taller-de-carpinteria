<?php

declare(strict_types=1);

namespace App\Domain\Biblioteca;

use App\Core\Database;
use InvalidArgumentException;

/**
 * Asistente local: recupera fragmentos de la biblioteca y de la base global.
 * No llama a ningún modelo externo; las respuestas son extractos citados.
 */
final class Asistente
{
    /**
     * @return array{evento_id:int,respuesta:string,resultados:list<array<string,mixed>>,propuesta:array<string,mixed>,aprendido:bool}
     */
    public static function consultar(?int $usuarioId, string $pregunta): array
    {
        $pregunta = trim($pregunta);
        if (mb_strlen($pregunta) < 3) {
            throw new InvalidArgumentException('Escribe una pregunta de al menos 3 caracteres.');
        }
        if (mb_strlen($pregunta) > 500) {
            throw new InvalidArgumentException('La pregunta es demasiado larga (máximo 500 caracteres).');
        }

        $inicio = hrtime(true);
        $resultados = self::buscar($usuarioId, $pregunta);
        $propuesta = Propuestas::para($pregunta, $resultados);
        $respuesta = $resultados === []
            ? 'No encontré fragmentos en la biblioteca, pero te dejo una propuesta de trabajo y puedes subir el manual que falte.'
            : (string) $propuesta['respuesta'];

        $pdo = Database::pdo();
        $fragmentos = array_map(
            static fn (array $r): array => [
                'id' => (int) $r['id'],
                'texto' => mb_substr((string) $r['texto'], 0, 500),
                'documento' => (string) $r['documento'],
                'pagina' => $r['pagina'] !== null ? (int) $r['pagina'] : null,
            ],
            array_slice($resultados, 0, 3)
        );
        $contexto = json_encode(
            ['pregunta' => $pregunta, 'resultados' => array_column($resultados, 'id'), 'fragmentos' => $fragmentos],
            JSON_UNESCAPED_UNICODE
        );

        $pdo->prepare(
            'INSERT INTO eventos_ia (usuario_id, tipo, contexto_json, propuesta, modelo, latencia_ms)
             VALUES (?, ?, ?, ?, ?, ?)'
        )->execute([
            $usuarioId,
            'consulta',
            $contexto,
            $respuesta,
            'rag-local',
            (int) round((hrtime(true) - $inicio) / 1e6),
        ]);
        $eventoId = Database::ultimoId($pdo);

        return [
            'evento_id' => $eventoId,
            'respuesta' => $respuesta,
            'resultados' => $resultados,
            'propuesta' => $propuesta,
            'aprendido' => false,
        ];
    }

    /**
     * @return array{aprendido:bool,mensaje:string}
     */
    public static function feedback(int $usuarioId, int $eventoId, bool $util, string $correccion = ''): array
    {
        $correccion = trim($correccion);
        if (mb_strlen($correccion) > 1000) {
            throw new InvalidArgumentException('La corrección es demasiado larga (máximo 1000 caracteres).');
        }

        $pdo = Database::pdo();
        $st = $pdo->prepare('SELECT id, contexto_json, propuesta FROM eventos_ia WHERE id = ? AND usuario_id = ? LIMIT 1');
        $st->execute([$eventoId, $usuarioId]);
        $evento = $st->fetch();
        if (!$evento) {
            throw new InvalidArgumentException('Ese evento no existe o no te pertenece.');
        }

        $pdo->prepare('UPDATE eventos_ia SET aceptada = ?, correccion = ? WHERE id = ? AND usuario_id = ?')
            ->execute([$util ? 1 : 0, $correccion === '' ? null : $correccion, $eventoId, $usuarioId]);

        if (!$util || $correccion !== '') {
            return ['aprendido' => false, 'mensaje' => 'Gracias; la corrección queda registrada para revisión.'];
        }

        $contexto = json_decode((string) $evento['contexto_json'], true);
        $pregunta = is_array($contexto) ? trim((string) ($contexto['pregunta'] ?? '')) : '';
        $fragmentos = is_array($contexto) ? ($contexto['fragmentos'] ?? []) : [];
        if ($pregunta === '' || !is_array($fragmentos) || $fragmentos === []) {
            return ['aprendido' => false, 'mensaje' => 'Gracias; no había suficiente contexto para guardar una FAQ.'];
        }

        $partes = [];
        foreach ($fragmentos as $fragmento) {
            if (is_array($fragmento) && isset($fragmento['texto'])) {
                $partes[] = (string) $fragmento['texto'];
            }
        }
        $texto = $pregunta . "\n\n" . implode("\n\n", $partes);
        $hash = hash('sha256', 'faq|' . $usuarioId . '|' . $texto);
        $existe = $pdo->prepare('SELECT id FROM corpus_ia WHERE hash = ? LIMIT 1');
        $existe->execute([$hash]);
        if ($existe->fetch()) {
            return ['aprendido' => false, 'mensaje' => 'Esa FAQ ya estaba en tu biblioteca.'];
        }

        $pdo->prepare(
            "INSERT INTO corpus_ia
                (tipo, titulo, texto, usuario_id, fuente_nombre, hash, activo, tokens)
             VALUES ('faq', ?, ?, ?, 'feedback', ?, 1, ?)"
        )->execute([
            mb_substr($pregunta, 0, 190),
            $texto,
            $usuarioId,
            $hash,
            (int) ceil(mb_strlen($texto) / 4),
        ]);

        return ['aprendido' => true, 'mensaje' => 'Guardado como FAQ. La próxima búsqueda podrá encontrarlo.'];
    }

    /**
     * Evidencias para el diagnóstico y otros módulos.
     * @return list<array<string,mixed>>
     */
    public static function evidencias(?int $usuarioId, string $consulta, int $limite = 4): array
    {
        $consulta = trim($consulta);
        if (mb_strlen($consulta) < 2) {
            return [];
        }
        return array_slice(self::buscar($usuarioId, $consulta, max(1, $limite * 2)), 0, max(1, $limite));
    }

    /**
     * Evidencias con una fuente distinta por resultado (para diagnóstico).
     * @return list<array<string,mixed>>
     */
    public static function evidenciasDiversas(?int $usuarioId, string $consulta, int $limite = 2, int $candidatos = 60): array
    {
        $consulta = trim($consulta);
        if (mb_strlen($consulta) < 2) {
            return [];
        }
        $salida = [];
        $vistos = [];
        foreach (self::buscar($usuarioId, $consulta, max($limite, $candidatos)) as $fila) {
            $documento = (string) $fila['documento'];
            if (isset($vistos[$documento])) {
                continue;
            }
            $vistos[$documento] = true;
            $salida[] = $fila;
            if (count($salida) >= $limite) {
                break;
            }
        }
        return $salida;
    }

    /** @return list<array<string,mixed>> */
    private static function buscar(?int $usuarioId, string $pregunta, int $limite = 6): array
    {
        $pdo = Database::pdo();
        $usuario = $usuarioId ?? 0;
        $driver = Database::driverName();

        if ($driver === 'pgsql') {
            try {
                $st = $pdo->prepare(
                    "WITH q AS (SELECT websearch_to_tsquery('spanish', ?) AS query)
                     SELECT c.id, c.titulo, c.texto, c.pagina, c.documento_id,
                            COALESCE(d.nombre, c.fuente_nombre, c.titulo) AS documento,
                            ts_rank_cd(c.tsv, q.query) AS rank
                     FROM corpus_ia c
                     LEFT JOIN biblioteca_documentos d ON d.id = c.documento_id
                     CROSS JOIN q
                     WHERE c.activo = 1
                       AND c.tsv @@ q.query
                       AND (c.usuario_id IS NULL OR c.usuario_id = ?)
                     ORDER BY rank DESC, c.id DESC
                     LIMIT " . max(1, $limite)
                );
                $st->execute([$pregunta, $usuario]);
                $filas = $st->fetchAll();
                if ($filas !== []) {
                    return self::formatear($filas);
                }
            } catch (\Throwable $e) {
                error_log('RAG FTS: ' . $e->getMessage());
            }
        }

        return self::buscarPorPalabras($usuario, $pregunta, $driver, $limite);
    }

    /** @return list<array<string,mixed>> */
    private static function buscarPorPalabras(int $usuario, string $pregunta, string $driver, int $limite = 6): array
    {
        $tokens = self::tokens($pregunta);
        if ($tokens === []) {
            return [];
        }
        $like = $driver === 'pgsql' ? 'ILIKE' : 'LIKE';
        $condiciones = [];
        $parametros = [];
        foreach ($tokens as $token) {
            $condiciones[] = "c.texto {$like} ?";
            $parametros[] = '%' . $token . '%';
        }

        $sql = "SELECT c.id, c.titulo, c.texto, c.pagina, c.documento_id,
                       COALESCE(d.nombre, c.fuente_nombre, c.titulo) AS documento,
                       0 AS rank
                FROM corpus_ia c
                LEFT JOIN biblioteca_documentos d ON d.id = c.documento_id
                WHERE c.activo = 1
                  AND (c.usuario_id IS NULL OR c.usuario_id = ?)
                  AND (" . implode(' OR ', $condiciones) . ")
                ORDER BY c.id DESC
                LIMIT " . max(1, $limite);
        $st = Database::pdo()->prepare($sql);
        $st->execute(array_merge([$usuario], $parametros));

        return self::formatear($st->fetchAll());
    }

    /**
     * @param list<array<string,mixed>> $filas
     * @return list<array<string,mixed>>
     */
    private static function formatear(array $filas): array
    {
        return array_map(static function (array $f): array {
            return [
                'id' => (int) $f['id'],
                'titulo' => (string) $f['titulo'],
                'texto' => (string) $f['texto'],
                'pagina' => $f['pagina'] !== null ? (int) $f['pagina'] : null,
                'documento' => (string) $f['documento'],
                'rank' => (float) ($f['rank'] ?? 0),
            ];
        }, $filas);
    }

    /** @return list<string> */
    private static function tokens(string $pregunta): array
    {
        $palabras = preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($pregunta)) ?: [];
        $vacias = [
            'para', 'como', 'este', 'esta', 'esto', 'estos', 'estas', 'sobre', 'desde', 'hasta',
            'entre', 'cuando', 'donde', 'porque', 'cuanto', 'cuanta', 'cuantos', 'cuantas',
            'hacer', 'hace', 'hago', 'puedo', 'debo', 'tengo', 'tiene', 'sirve', 'sirven',
            'cual', 'cuales', 'quien', 'quienes', 'mucho', 'mucha', 'muchos', 'muchas',
            'con', 'por', 'del', 'las', 'los', 'una', 'unos', 'unas', 'que', 'sus', 'mas',
        ];
        $tokens = [];
        foreach ($palabras as $palabra) {
            if (mb_strlen($palabra) >= 4 && !in_array($palabra, $vacias, true)) {
                $tokens[] = $palabra;
            }
            if (count($tokens) >= 6) {
                break;
            }
        }
        return array_values(array_unique($tokens));
    }
}
