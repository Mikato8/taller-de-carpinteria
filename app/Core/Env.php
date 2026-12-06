<?php

declare(strict_types=1);

namespace App\Core;

final class Env
{
    /** @param list<string> $rutas */
    public static function load(array $rutas): void
    {
        foreach ($rutas as $ruta) {
            if (!is_file($ruta)) {
                continue;
            }
            $lineas = file($ruta, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
            foreach ($lineas as $linea) {
                $linea = trim($linea);
                if ($linea === '' || str_starts_with($linea, '#') || !str_contains($linea, '=')) {
                    continue;
                }
                [$clave, $valor] = explode('=', $linea, 2);
                $clave = trim($clave);
                $valor = trim($valor);
                if (strlen($valor) >= 2) {
                    $primero = $valor[0];
                    $ultimo = $valor[strlen($valor) - 1];
                    if (($primero === '"' && $ultimo === '"') || ($primero === "'" && $ultimo === "'")) {
                        $valor = substr($valor, 1, -1);
                    }
                }
                if (getenv($clave) === false) {
                    putenv("{$clave}={$valor}");
                    $_ENV[$clave] = $valor;
                }
            }
        }
    }

    public static function get(string $clave, ?string $defecto = null): ?string
    {
        $valor = getenv($clave);
        return $valor === false ? $defecto : $valor;
    }
}
