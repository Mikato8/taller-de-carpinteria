<?php

declare(strict_types=1);

namespace App\Core;

final class Session
{
    public static function iniciar(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $seguro = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        session_name('tallerabierto');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => $seguro,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }

    public static function get(string $clave, mixed $defecto = null): mixed
    {
        self::iniciar();
        return $_SESSION[$clave] ?? $defecto;
    }

    public static function set(string $clave, mixed $valor): void
    {
        self::iniciar();
        $_SESSION[$clave] = $valor;
    }

    public static function quitar(string $clave): void
    {
        self::iniciar();
        unset($_SESSION[$clave]);
    }

    /** Guarda un mensaje para la siguiente petición y lo devuelve una sola vez. */
    public static function flash(string $clave, ?string $valor = null): ?string
    {
        self::iniciar();
        if ($valor !== null) {
            $_SESSION['_flash'][$clave] = $valor;
            return null;
        }
        $mensaje = $_SESSION['_flash'][$clave] ?? null;
        unset($_SESSION['_flash'][$clave]);
        return $mensaje;
    }
}
