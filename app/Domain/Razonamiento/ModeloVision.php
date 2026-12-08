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
        $prompt = 'What is in this image? Describe the main object, visible parts, material, and any readable text or measurements. Do not invent.';
        $payload = json_encode([
            'model' => self::modelo(),
            'stream' => false,
            'messages' => [[
                'role' => 'user',
                'content' => $prompt,
                'images' => [$base64],
            ]],
            'options' => ['temperature' => 0.1, 'num_predict' => 220],
        ], JSON_UNESCAPED_UNICODE);

        $ch = curl_init(self::url() . '/api/chat');
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 120,
            CURLOPT_CONNECTTIMEOUT => 3,
        ]);
        $respuesta = curl_exec($ch);
        $codigo = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if (!is_string($respuesta) || $codigo < 200 || $codigo >= 300) {
            throw new RuntimeException('El modelo de visión rechazó la imagen (HTTP ' . $codigo . ').');
        }
        $datos = json_decode($respuesta, true);
        $texto = trim((string) ($datos['message']['content'] ?? ''));
        if ($texto === '') {
            throw new RuntimeException('El modelo de visión no devolvió descripción.');
        }
        return mb_substr($texto, 0, 1600);
    }

    private static function url(): string
    {
        $url = (string) (getenv('LOCAL_VISION_URL') ?: getenv('LOCAL_LLM_URL') ?: '');
        $url = preg_replace('#/v1/?$#', '', rtrim($url, '/')) ?? '';
        return $url;
    }

    private static function modelo(): string
    {
        return (string) (getenv('LOCAL_VISION_MODEL') ?: 'moondream:1.8b');
    }
}
