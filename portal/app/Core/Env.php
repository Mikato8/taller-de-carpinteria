<?php
declare(strict_types=1);

namespace TallerAbierto\Core;

final class Env
{
    private static array $valores = [];
    private static bool $cargado = false;

    public static function cargar(?string $ruta = null): void
    {
        if (self::$cargado) {
            return;
        }
        $ruta ??= getenv('ENV_FILE') ?: dirname(__DIR__, 2) . '/.env';
        if (is_readable($ruta)) {
            foreach (file($ruta, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $linea) {
                $linea = trim($linea);
                if ($linea === '' || str_starts_with($linea, '#') || !str_contains($linea, '=')) {
                    continue;
                }
                [$clave, $valor] = explode('=', $linea, 2);
                $clave = trim($clave);
                $valor = trim($valor);
                if ((str_starts_with($valor, '"') && str_ends_with($valor, '"'))
                    || (str_starts_with($valor, "'") && str_ends_with($valor, "'"))) {
                    $valor = substr($valor, 1, -1);
                }
                self::$valores[$clave] = $valor;
            }
        }
        self::$cargado = true;
    }

    public static function get(string $clave, ?string $defecto = null): ?string
    {
        self::cargar();
        $valor = self::$valores[$clave] ?? getenv($clave);
        return $valor === false || $valor === '' ? $defecto : (string) $valor;
    }
}
