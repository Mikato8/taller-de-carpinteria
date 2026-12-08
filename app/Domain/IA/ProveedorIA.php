<?php

declare(strict_types=1);

namespace App\Domain\IA;

use App\Core\Database;
use InvalidArgumentException;
use RuntimeException;

final class ProveedorIA
{
    /** @return array<string,array<string,string>> */
    public static function catalogo(): array
    {
        return [
            'gemini' => [
                'nombre' => 'Google Gemini',
                'modelo' => 'gemini-flash-latest',
                'clave' => 'https://aistudio.google.com/app/apikey',
                'nota' => 'Nivel gratuito de Google AI Studio. Revisa límites y privacidad.',
            ],
            'groq' => [
                'nombre' => 'Groq',
                'modelo' => 'llama-3.3-70b-versatile',
                'clave' => 'https://console.groq.com/keys',
                'nota' => 'Nivel gratuito de Groq; modelos abiertos con límite de velocidad.',
            ],
            'openrouter' => [
                'nombre' => 'OpenRouter',
                'modelo' => 'meta-llama/llama-3.3-70b-instruct:free',
                'clave' => 'https://openrouter.ai/keys',
                'nota' => 'Usa solo modelos con sufijo :free. Revisa límites diarios.',
            ],
        ];
    }

    /** @return list<array<string,mixed>> */
    public static function listar(int $usuarioId): array
    {
        $st = Database::pdo()->prepare(
            'SELECT id, proveedor, etiqueta, modelo, clave_ultimos, activo, creado_en
             FROM proveedores_ia WHERE usuario_id = ? ORDER BY activo DESC, id DESC'
        );
        $st->execute([$usuarioId]);
        $salida = [];
        foreach ($st->fetchAll() as $fila) {
            $fila['nombre'] = self::catalogo()[(string) $fila['proveedor']]['nombre'] ?? (string) $fila['proveedor'];
            $fila['clave_mascarada'] = '•••• •••• ' . (string) $fila['clave_ultimos'];
            $fila['activo'] = (bool) $fila['activo'];
            unset($fila['clave_cifrada']);
            $salida[] = $fila;
        }
        return $salida;
    }

    public static function guardar(int $usuarioId, string $proveedor, string $etiqueta, string $modelo, string $clave, bool $activo): int
    {
        $cat = self::catalogo();
        if (!isset($cat[$proveedor])) {
            throw new InvalidArgumentException('Proveedor no soportado.');
        }
        $clave = trim($clave);
        if (strlen($clave) < 12) {
            throw new InvalidArgumentException('La API key parece incompleta.');
        }
        $etiqueta = trim($etiqueta) !== '' ? trim($etiqueta) : $cat[$proveedor]['nombre'];
        $modelo = trim($modelo) !== '' ? trim($modelo) : $cat[$proveedor]['modelo'];
        if (mb_strlen($etiqueta) > 120 || mb_strlen($modelo) > 120) {
            throw new InvalidArgumentException('Etiqueta o modelo demasiado largos.');
        }
        $pdo = Database::pdo();
        if ($activo) {
            $pdo->prepare('UPDATE proveedores_ia SET activo = 0 WHERE usuario_id = ?')->execute([$usuarioId]);
        }
        $pdo->prepare(
            'INSERT INTO proveedores_ia (usuario_id, proveedor, etiqueta, modelo, clave_cifrada, clave_ultimos, activo)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            $usuarioId,
            $proveedor,
            $etiqueta,
            $modelo,
            Crypto::cifrar($clave),
            substr($clave, -4),
            $activo ? 1 : 0,
        ]);
        return Database::ultimoId($pdo);
    }

    public static function activar(int $usuarioId, int $id): void
    {
        $pdo = Database::pdo();
        $st = $pdo->prepare('SELECT id FROM proveedores_ia WHERE id = ? AND usuario_id = ?');
        $st->execute([$id, $usuarioId]);
        if (!$st->fetch()) {
            throw new RuntimeException('Proveedor no encontrado.');
        }
        $pdo->prepare('UPDATE proveedores_ia SET activo = 0 WHERE usuario_id = ?')->execute([$usuarioId]);
        $pdo->prepare('UPDATE proveedores_ia SET activo = 1, actualizado_en = CURRENT_TIMESTAMP(3) WHERE id = ? AND usuario_id = ?')->execute([$id, $usuarioId]);
    }

    public static function eliminar(int $usuarioId, int $id): void
    {
        Database::pdo()->prepare('DELETE FROM proveedores_ia WHERE id = ? AND usuario_id = ?')->execute([$id, $usuarioId]);
    }

    /** @return array<string,mixed>|null */
    public static function activo(int $usuarioId): ?array
    {
        $st = Database::pdo()->prepare(
            'SELECT * FROM proveedores_ia WHERE usuario_id = ? AND activo = 1 ORDER BY id DESC LIMIT 1'
        );
        $st->execute([$usuarioId]);
        $fila = $st->fetch();
        if (!$fila) {
            return null;
        }
        $fila['clave'] = Crypto::descifrar((string) $fila['clave_cifrada']);
        $fila['nombre'] = self::catalogo()[(string) $fila['proveedor']]['nombre'] ?? (string) $fila['proveedor'];
        unset($fila['clave_cifrada']);
        return $fila;
    }

    public static function probar(int $usuarioId, int $id): string
    {
        $st = Database::pdo()->prepare('SELECT * FROM proveedores_ia WHERE id = ? AND usuario_id = ?');
        $st->execute([$id, $usuarioId]);
        $fila = $st->fetch();
        if (!$fila) {
            throw new RuntimeException('Proveedor no encontrado.');
        }
        $clave = Crypto::descifrar((string) $fila['clave_cifrada']);
        return self::llamar((string) $fila['proveedor'], $clave, (string) $fila['modelo'], 'Responde únicamente con la palabra: OK');
    }

    public static function llamar(string $proveedor, string $clave, string $modelo, string $prompt): string
    {
        if (!function_exists('curl_init')) {
            throw new RuntimeException('Falta cURL en el servidor.');
        }
        $cat = self::catalogo();
        if (!isset($cat[$proveedor])) {
            throw new InvalidArgumentException('Proveedor no soportado.');
        }

        $headers = ['Content-Type: application/json'];
        if ($proveedor === 'gemini') {
            $url = 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($modelo) . ':generateContent';
            $headers[] = 'X-goog-api-key: ' . $clave;
            $payload = [
                'contents' => [['role' => 'user', 'parts' => [['text' => $prompt]]]],
                'generationConfig' => ['temperature' => 0.2, 'maxOutputTokens' => 700],
            ];
        } else {
            $url = $proveedor === 'groq'
                ? 'https://api.groq.com/openai/v1/chat/completions'
                : 'https://openrouter.ai/api/v1/chat/completions';
            $headers[] = 'Authorization: Bearer ' . $clave;
            if ($proveedor === 'openrouter') {
                $headers[] = 'HTTP-Referer: https://tallerabierto.mx';
                $headers[] = 'X-Title: TallerAbierto';
            }
            $payload = [
                'model' => $modelo,
                'temperature' => 0.2,
                'max_tokens' => 700,
                'messages' => [
                    ['role' => 'system', 'content' => 'Eres un maestro carpintero. No alteres medidas ni planes ya calculados.'],
                    ['role' => 'user', 'content' => $prompt],
                ],
            ];
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 25,
            CURLOPT_CONNECTTIMEOUT => 5,
        ]);
        $respuesta = curl_exec($ch);
        $codigo = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if (!is_string($respuesta) || $codigo < 200 || $codigo >= 300) {
            $detalle = '';
            $json = is_string($respuesta) ? json_decode($respuesta, true) : null;
            if (is_array($json)) {
                $detalle = (string) ($json['error']['message'] ?? $json['message'] ?? '');
            }
            $detalle = $detalle !== '' ? ' ' . mb_substr($detalle, 0, 180) : ($error !== '' ? ' ' . $error : '');
            throw new RuntimeException('El proveedor rechazó la solicitud (HTTP ' . $codigo . ').' . $detalle);
        }

        $datos = json_decode($respuesta, true);
        $texto = '';
        if ($proveedor === 'gemini') {
            foreach ((array) ($datos['candidates'][0]['content']['parts'] ?? []) as $parte) {
                $texto .= (string) ($parte['text'] ?? '');
            }
        } else {
            $texto = (string) ($datos['choices'][0]['message']['content'] ?? '');
        }
        $texto = trim($texto);
        if ($texto === '') {
            throw new RuntimeException('El proveedor respondió sin texto.');
        }
        return mb_substr($texto, 0, 2400);
    }
}
