<?php

declare(strict_types=1);

namespace App\Domain\Razonamiento;

use RuntimeException;

/**
 * Análisis visual local opcional (Ollama + Moondream/Llava).
 * Devuelve una descripción; no decide medidas ni sustituye la validación.
 */
final class ModeloVision
{
    private static ?array $config = null;

    public static function disponible(): bool
    {
        return self::url() !== '' && self::modelo() !== '' && function_exists('curl_init');
    }

    public static function describir(string $imagenBase64): string
    {
        if (!self::disponible()) {
            throw new RuntimeException('El modelo de visión local no está configurado.');
        }
        $base64 = preg_replace('#^data:image/[a-z0-9.+-]+;base64,#i', '', trim($imagenBase64)) ?? '';
        if (strlen($base64) < 100) {
            throw new RuntimeException('La imagen no tiene datos suficientes.');
        }
        $token = self::token();
        if ($token !== '') {
            $payload = json_encode(['imagen_base64' => $base64], JSON_UNESCAPED_UNICODE);
            $url = rtrim(self::url(), '/') . '/vision';
            $headers = ['Content-Type: application/json', 'Authorization: Bearer ' . $token];
        } else {
            $payload = json_encode([
                'model' => self::modelo(),
                'stream' => false,
                'messages' => [[
                    'role' => 'user',
                    'content' => 'What is in this image? Describe the main object, visible parts, material, and any readable text or measurements. Do not invent.',
                    'images' => [$base64],
                ]],
                'options' => ['temperature' => 0.1, 'num_predict' => 180],
            ], JSON_UNESCAPED_UNICODE);
            $url = self::url() . '/api/chat';
            $headers = ['Content-Type: application/json'];
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 150,
            CURLOPT_CONNECTTIMEOUT => 5,
        ]);
        $respuesta = curl_exec($ch);
        $codigo = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if (!is_string($respuesta) || $codigo < 200 || $codigo >= 300) {
            throw new RuntimeException('El modelo de visión rechazó la imagen (HTTP ' . $codigo . ').');
        }
        $datos = json_decode($respuesta, true);
        $texto = trim((string) ($token !== ''
            ? ($datos['descripcion'] ?? '')
            : ($datos['message']['content'] ?? '')));
        if ($texto === '') {
            throw new RuntimeException('El modelo de visión no devolvió descripción.');
        }
        return mb_substr($texto, 0, 1600);
    }

    /** @return array{url:string,token:string,modelo:string} */
    private static function config(): array
    {
        if (self::$config !== null) {
            return self::$config;
        }
        $db = VisionEndpoint::obtener();
        if ($db !== null && $db['url'] !== '' && $db['token'] !== '') {
            return self::$config = $db;
        }
        $url = (string) (getenv('LOCAL_VISION_URL') ?: getenv('LOCAL_LLM_URL') ?: '');
        $url = preg_replace('#/v1/?$#', '', rtrim($url, '/')) ?? '';
        return self::$config = [
            'url' => $url,
            'token' => (string) (getenv('LOCAL_VISION_TOKEN') ?: ''),
            'modelo' => (string) (getenv('LOCAL_VISION_MODEL') ?: 'moondream:1.8b'),
        ];
    }

    private static function url(): string
    {
        return self::config()['url'];
    }

    private static function token(): string
    {
        return self::config()['token'];
    }

    private static function modelo(): string
    {
        return self::config()['modelo'];
    }
}
