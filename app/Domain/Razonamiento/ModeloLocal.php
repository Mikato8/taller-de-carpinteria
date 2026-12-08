<?php

declare(strict_types=1);

namespace App\Domain\Razonamiento;

/**
 * Enriquecimiento opcional con un modelo local compatible con OpenAI.
 * El modelo NO calcula medidas ni sustituye la validación: solo explica
 * el plan ya generado. Si no hay servidor, devuelve el plan intacto.
 */
final class ModeloLocal
{
    /** @return array{url:string,modelo:string,timeout:int} */
    private static function config(): array
    {
        return [
            'url' => rtrim((string) (getenv('LOCAL_LLM_URL') ?: ''), '/'),
            'modelo' => (string) (getenv('LOCAL_LLM_MODEL') ?: ''),
            'timeout' => max(1, min(20, (int) (getenv('LOCAL_LLM_TIMEOUT') ?: 8))),
        ];
    }

    public static function disponible(): bool
    {
        $c = self::config();
        return $c['url'] !== '' && $c['modelo'] !== '' && function_exists('curl_init');
    }

    /**
     * @param array<string,mixed> $resultado
     * @return array<string,mixed>
     */
    public static function enriquecer(array $resultado): array
    {
        if (!self::disponible() || !isset($resultado['definicion'])) {
            $resultado['explicacion'] = null;
            $resultado['modelo_local'] = false;
            return $resultado;
        }

        $c = self::config();
        $def = $resultado['definicion'];
        $lineas = [];
        foreach (($resultado['paneles'] ?? []) as $p) {
            $lineas[] = '- ' . $p['etiqueta'] . ': ' . $p['cantidad'] . ' × ' . $p['largo_mm'] . '×' . $p['ancho_mm'] . '×' . $p['espesor_mm'] . ' mm';
            if (count($lineas) >= 12) break;
        }
        $prompt = "Eres un maestro carpintero. La aplicación ya razonó y validó este plan. "
            . "No cambies ni inventes medidas, piezas ni pasos; solo explica el plan en español claro, "
            . "señala 3 riesgos prácticos y 3 comprobaciones antes de cortar.\n\n"
            . 'Petición: ' . mb_substr((string) ($resultado['peticion'] ?? ''), 0, 600) . "\n"
            . 'Tipo: ' . (string) ($resultado['tipo'] ?? '') . "\n"
            . 'Plan: ' . (string) ($def['nombre'] ?? '') . "\n"
            . "Piezas:\n" . implode("\n", $lineas) . "\n"
            . 'Razonamiento local: ' . implode(' ', array_slice((array) ($resultado['razonamiento'] ?? []), 0, 8)) . "\n\n"
            . 'Responde en máximo 140 palabras, sin tablas y sin afirmar certificaciones.';

        $esOllama = (getenv('LOCAL_LLM_API') ?: (str_contains($c['url'], '11434') ? 'ollama' : 'openai')) === 'ollama';
        $mensajes = [
            ['role' => 'system', 'content' => 'Responde solo con la explicación solicitada. No alteres medidas ni planes.'],
            ['role' => 'user', 'content' => $prompt],
        ];
        if ($esOllama) {
            $base = preg_replace('#/v1/?$#', '', $c['url']);
            $payload = json_encode([
                'model' => $c['modelo'],
                'stream' => false,
                'think' => false,
                'options' => ['temperature' => 0.2, 'num_predict' => 320],
                'messages' => $mensajes,
            ], JSON_UNESCAPED_UNICODE);
            $url = rtrim((string) $base, '/') . '/api/chat';
        } else {
            $payload = json_encode([
                'model' => $c['modelo'],
                'temperature' => 0.2,
                'max_tokens' => 320,
                'messages' => $mensajes,
            ], JSON_UNESCAPED_UNICODE);
            $url = $c['url'] . '/chat/completions';
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $c['timeout'],
            CURLOPT_CONNECTTIMEOUT => 2,
        ]);
        $respuesta = curl_exec($ch);
        $codigo = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if (!is_string($respuesta) || $codigo < 200 || $codigo >= 300) {
            $resultado['explicacion'] = null;
            $resultado['modelo_local'] = false;
            return $resultado;
        }
        $datos = json_decode($respuesta, true);
        $texto = trim((string) ($esOllama
            ? ($datos['message']['content'] ?? '')
            : ($datos['choices'][0]['message']['content'] ?? '')));
        $resultado['explicacion'] = $texto !== '' ? mb_substr($texto, 0, 2400) : null;
        $resultado['modelo_local'] = $resultado['explicacion'] !== null;
        return $resultado;
    }
}
