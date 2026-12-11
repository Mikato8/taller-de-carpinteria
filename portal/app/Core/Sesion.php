<?php
declare(strict_types=1);

namespace TallerAbierto\Core;

final class Sesion
{
    public static function iniciar(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        session_set_cookie_params([
            'httponly' => true,
            'secure' => (($_SERVER['HTTPS'] ?? '') !== ''),
            'samesite' => 'Lax',
            'path' => '/',
        ]);
        session_start();
    }

    public static function csrf(): string
    {
        self::iniciar();
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(24));
        }
        return $_SESSION['csrf'];
    }

    public static function validarCsrf(?string $token): bool
    {
        self::iniciar();
        return is_string($token) && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
    }

    public static function flash(string $clave, ?string $valor = null): ?string
    {
        self::iniciar();
        if ($valor !== null) {
            $_SESSION['flash'][$clave] = $valor;
            return null;
        }
        $dato = $_SESSION['flash'][$clave] ?? null;
        unset($_SESSION['flash'][$clave]);
        return $dato;
    }

    /** Límite simple por sesión: máximo N envíos por ventana de segundos. */
    public static function permitirEnvio(string $clave, int $maximo = 3, int $ventana = 600): bool
    {
        self::iniciar();
        $ahora = time();
        $historial = array_values(array_filter($_SESSION['limites'][$clave] ?? [], fn ($t) => $ahora - (int) $t < $ventana));
        if (count($historial) >= $maximo) {
            $_SESSION['limites'][$clave] = $historial;
            return false;
        }
        $historial[] = $ahora;
        $_SESSION['limites'][$clave] = $historial;
        return true;
    }
}
