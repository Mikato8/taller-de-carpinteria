<?php

declare(strict_types=1);

namespace App\Support;

use App\Core\Database;
use App\Core\Env;

/**
 * Diagnóstico de los servicios Neon. No devuelve tokens ni cadenas de conexión;
 * solo si están configurados y si responden.
 */
final class Neon
{
    /** @return array<string,array<string,mixed>> */
    public static function estado(): array
    {
        return [
            'postgres' => self::postgres(),
            'functions' => self::functions(),
            'auth' => self::auth(),
            'ai_gateway' => self::aiGateway(),
            'realtime' => self::realtime(),
        ];
    }

    /** @return array<string,mixed> */
    private static function postgres(): array
    {
        $salud = Database::salud();
        return [
            'ok' => (bool) $salud['ok'],
            'driver' => $salud['driver'] ?? null,
            'tablas' => $salud['tablas'] ?? null,
            'error' => $salud['error'] ?? null,
        ];
    }

    /** @return array<string,mixed> */
    private static function functions(): array
    {
        $branch = (string) Env::get('NEON_BRANCH_ID', '');
        $sufijo = ltrim((string) Env::get('NEON_FUNCTION_HOST_SUFFIX', ''), '.');
        if ($branch === '' || $sufijo === '') {
            return ['ok' => false, 'configurado' => false, 'error' => 'faltan NEON_BRANCH_ID y NEON_FUNCTION_HOST_SUFFIX'];
        }

        $respuesta = self::http("https://{$branch}-hello.{$sufijo}/");
        return [
            'ok' => $respuesta['http'] >= 200 && $respuesta['http'] < 300,
            'configurado' => true,
            'http' => $respuesta['http'],
            'respuesta' => substr(trim($respuesta['body']), 0, 80),
            'error' => $respuesta['error'],
        ];
    }

    /** @return array<string,mixed> */
    private static function auth(): array
    {
        $url = (string) Env::get('NEON_AUTH_JWKS_URL', '');
        if ($url === '') {
            return ['ok' => false, 'configurado' => false, 'error' => 'falta NEON_AUTH_JWKS_URL'];
        }

        $respuesta = self::http($url);
        $json = json_decode($respuesta['body'], true);
        $llaves = is_array($json['keys'] ?? null) ? count($json['keys']) : 0;

        return [
            'ok' => $respuesta['http'] === 200 && $llaves > 0,
            'configurado' => true,
            'http' => $respuesta['http'],
            'llaves' => $llaves,
            'error' => $respuesta['error'],
        ];
    }

    /** @return array<string,mixed> */
    private static function aiGateway(): array
    {
        $base = (string) Env::get('NEON_AI_GATEWAY_BASE_URL', '');
        $token = (string) Env::get('NEON_AI_GATEWAY_TOKEN', '');
        if ($base === '' || $token === '') {
            return ['ok' => false, 'configurado' => false, 'error' => 'faltan NEON_AI_GATEWAY_BASE_URL y NEON_AI_GATEWAY_TOKEN'];
        }

        $respuesta = self::http(rtrim($base, '/') . '/v1/models', ['Authorization: Bearer ' . $token]);
        $json = json_decode($respuesta['body'], true);
        $modelos = is_array($json['data'] ?? null) ? count($json['data']) : 0;
        $modelo = (string) ($json['data'][0]['id'] ?? 'claude-haiku-4-5');

        $prueba = self::http(
            rtrim($base, '/') . '/v1/chat/completions',
            ['Authorization: Bearer ' . $token, 'Content-Type: application/json'],
            'POST',
            json_encode([
                'model' => $modelo,
                'messages' => [['role' => 'user', 'content' => 'ok']],
                'max_tokens' => 1,
            ], JSON_UNESCAPED_UNICODE)
        );
        $completionsOk = $prueba['http'] === 200;
        $detalle = '';
        if (!$completionsOk) {
            $error = json_decode($prueba['body'], true);
            $detalle = (string) ($error['error']['message'] ?? 'AI Gateway no respondió');
        }

        return [
            'ok' => $respuesta['http'] === 200 && $modelos > 0 && $completionsOk,
            'configurado' => true,
            'http' => $respuesta['http'],
            'modelos' => $modelos,
            'completions_ok' => $completionsOk,
            'error' => $detalle !== '' ? $detalle : $respuesta['error'],
        ];
    }

    /** @return array<string,mixed> */
    private static function realtime(): array
    {
        $url = (string) Env::get('NEON_REALTIME_URL', '');
        if ($url === '') {
            return ['ok' => false, 'configurado' => false, 'error' => 'falta NEON_REALTIME_URL'];
        }

        $http = preg_replace('#^ws#', 'http', $url);
        $respuesta = self::http((string) $http);

        return [
            'ok' => $respuesta['http'] > 0,
            'configurado' => true,
            'http' => $respuesta['http'],
            'error' => $respuesta['error'],
        ];
    }

    /** @return array{http:int,body:string,error:string} */
    private static function http(string $url, array $cabeceras = [], string $metodo = 'GET', ?string $cuerpo = null): array
    {
        $ch = curl_init($url);
        $opciones = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_TIMEOUT => 6,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTPHEADER => array_merge(['Accept: application/json'], $cabeceras),
        ];
        if ($metodo === 'POST') {
            $opciones[CURLOPT_POST] = true;
            $opciones[CURLOPT_POSTFIELDS] = $cuerpo ?? '';
        }
        curl_setopt_array($ch, $opciones);
        $cuerpo = curl_exec($ch);
        $http = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        return ['http' => $http, 'body' => is_string($cuerpo) ? $cuerpo : '', 'error' => $error];
    }
}
