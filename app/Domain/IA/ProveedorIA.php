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
            'cohere' => [
                'nombre' => 'Cohere',
                'modelo' => 'command-a-03-2025',
                'clave' => 'https://dashboard.cohere.com/api-keys',
                'nota' => 'Clave Trial: 1,000 llamadas al mes y 20 RPM. Uso no comercial.',
            ],
            'nvidia' => [
                'nombre' => 'NVIDIA NIM',
                'modelo' => 'minimaxai/minimax-m3.1-flash',
                'clave' => 'https://build.nvidia.com',
                'nota' => 'Acceso de prototipo de NVIDIA Developer. Algunos modelos pueden estar saturados o retirados.',
            ],
            'custom' => [
                'nombre' => 'Personalizado (OpenAI compatible)',
                'modelo' => '',
                'clave' => '',
                'nota' => 'Pega la base URL del proveedor gratuito y su modelo. Debe ser HTTPS y usar /chat/completions.',
            ],
        ];
    }

    /** @return list<array<string,mixed>> */
    public static function listar(int $usuarioId): array
    {
        $st = Database::pdo()->prepare(
            'SELECT id, proveedor, etiqueta, modelo, base_url, clave_ultimos, activo, creado_en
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

    public static function guardar(int $usuarioId, string $proveedor, string $etiqueta, string $modelo, string $clave, bool $activo, string $baseUrl = ''): int
    {
        $cat = self::catalogo();
        if (!isset($cat[$proveedor])) {
            throw new InvalidArgumentException('Proveedor no soportado.');
        }
        $clave = trim($clave);
        $baseUrl = self::validarBaseUrl($proveedor, $baseUrl);
        if ($proveedor !== 'custom' && strlen($clave) < 12) {
            throw new InvalidArgumentException('La API key parece incompleta.');
        }
        $etiqueta = trim($etiqueta) !== '' ? trim($etiqueta) : $cat[$proveedor]['nombre'];
        $modelo = trim($modelo) !== '' ? trim($modelo) : $cat[$proveedor]['modelo'];
        if ($modelo === '') {
            throw new InvalidArgumentException('Indica el modelo del proveedor.');
        }
        if (mb_strlen($etiqueta) > 120 || mb_strlen($modelo) > 120) {
            throw new InvalidArgumentException('Etiqueta o modelo demasiado largos.');
        }
        $pdo = Database::pdo();
        if ($activo) {
            $pdo->prepare('UPDATE proveedores_ia SET activo = 0 WHERE usuario_id = ?')->execute([$usuarioId]);
        }
        $pdo->prepare(
            'INSERT INTO proveedores_ia (usuario_id, proveedor, etiqueta, modelo, base_url, clave_cifrada, clave_ultimos, activo)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            $usuarioId,
            $proveedor,
            $etiqueta,
            $modelo,
            $baseUrl,
            Crypto::cifrar($clave),
            $clave !== '' ? substr($clave, -4) : '—',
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
        return self::llamar((string) $fila['proveedor'], $clave, (string) $fila['modelo'], 'Responde únicamente con la palabra: OK', isset($fila['base_url']) ? (string) $fila['base_url'] : null);
    }

    public static function llamar(string $proveedor, string $clave, string $modelo, string $prompt, ?string $baseUrl = null): string
    {
        if (!function_exists('curl_init')) {
            throw new RuntimeException('Falta cURL en el servidor.');
        }
        $cat = self::catalogo();
        if (!isset($cat[$proveedor])) {
            throw new InvalidArgumentException('Proveedor no soportado.');
        }

        $headers = ['Content-Type: application/json'];
        if ($proveedor === 'nvidia' || $proveedor === 'cohere') {
            $headers[] = 'Authorization: Bearer ' . $clave;
            $payload = [
                'model' => $modelo,
                'temperature' => 0.2,
                'max_tokens' => 700,
                'stream' => false,
                'messages' => [
                    ['role' => 'system', 'content' => 'Eres un maestro carpintero. No alteres medidas ni planes ya calculados.'],
                    ['role' => 'user', 'content' => $prompt],
                ],
            ];
            $url = $proveedor === 'nvidia'
                ? 'https://integrate.api.nvidia.com/v1/chat/completions'
                : 'https://api.cohere.ai/compatibility/v1/chat/completions';
            return self::enviar($url, $headers, $payload, false, $proveedor === 'nvidia' ? 70 : 60);
        }
        if ($proveedor === 'custom') {
            $base = rtrim((string) $baseUrl, '/');
            $url = $base . '/chat/completions';
            if ($clave !== '') {
                $headers[] = 'Authorization: Bearer ' . $clave;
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
            return self::enviar($url, $headers, $payload, false);
        }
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

        return self::enviar($url, $headers, $payload, $proveedor === 'gemini');
    }

    /** @param list<string> $headers @param array<string,mixed> $payload */
    private static function enviar(string $url, array $headers, array $payload, bool $esGemini, int $timeout = 25): string
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_CONNECTTIMEOUT => 5,
        ]);
        $respuesta = curl_exec($ch);
        $codigo = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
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
        if ($esGemini) {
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

    private static function validarBaseUrl(string $proveedor, string $baseUrl): string
    {
        if ($proveedor !== 'custom') {
            return '';
        }
        $baseUrl = rtrim(trim($baseUrl), '/');
        $partes = parse_url($baseUrl);
        if (!is_array($partes) || ($partes['scheme'] ?? '') !== 'https' || empty($partes['host'])) {
            throw new InvalidArgumentException('La URL personalizada debe ser HTTPS y tener un dominio.');
        }
        $host = mb_strtolower((string) $partes['host']);
        if ($host === 'localhost' || str_ends_with($host, '.local') || filter_var($host, FILTER_VALIDATE_IP)) {
            throw new InvalidArgumentException('La URL personalizada debe apuntar a un proveedor público.');
        }
        return $baseUrl;
    }
}
