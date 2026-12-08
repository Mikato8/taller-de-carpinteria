<?php

declare(strict_types=1);

namespace App\Core;

use PDOException;
use RuntimeException;

final class Auth
{
    private static ?array $cache = null;
    private static bool $cargado = false;

    /** @return array{id:int,nombre:string,correo:string,rol:string}|null */
    public static function usuario(): ?array
    {
        if (self::$cargado) {
            return self::$cache;
        }
        self::$cargado = true;

        $id = (int) Session::get('usuario_id', 0);
        if ($id <= 0) {
            return null;
        }

        $st = Database::pdo()->prepare(
            "SELECT id, nombre, correo, rol FROM usuarios WHERE id = ? AND estado = 'activo' LIMIT 1"
        );
        $st->execute([$id]);
        $fila = $st->fetch();
        if (!$fila) {
            Session::quitar('usuario_id');
            return null;
        }

        return self::$cache = [
            'id' => (int) $fila['id'],
            'nombre' => (string) $fila['nombre'],
            'correo' => (string) $fila['correo'],
            'rol' => (string) $fila['rol'],
        ];
    }

    public static function id(): int
    {
        return (int) (self::usuario()['id'] ?? 0);
    }

    public static function esAdmin(): bool
    {
        return (self::usuario()['rol'] ?? '') === 'admin';
    }

    public static function intentar(string $correo, string $password): bool
    {
        $st = Database::pdo()->prepare(
            "SELECT id, password_hash FROM usuarios WHERE correo = ? AND estado = 'activo' LIMIT 1"
        );
        $st->execute([mb_strtolower(trim($correo))]);
        $fila = $st->fetch();

        if (!$fila || !password_verify($password, (string) $fila['password_hash'])) {
            return false;
        }

        Session::iniciar();
        session_regenerate_id(true);
        Session::set('usuario_id', (int) $fila['id']);
        self::$cargado = false;
        self::$cache = null;

        Database::pdo()
            ->prepare('UPDATE usuarios SET ultimo_acceso = CURRENT_TIMESTAMP(3) WHERE id = ?')
            ->execute([(int) $fila['id']]);

        return true;
    }

    /** @return array{id:int,nombre:string,correo:string} */
    public static function registrar(string $nombre, string $correo, string $password): array
    {
        $nombre = trim($nombre);
        $correo = mb_strtolower(trim($correo));

        if (mb_strlen($nombre) < 2 || mb_strlen($nombre) > 120) {
            throw new RuntimeException('Escribe tu nombre (2 a 120 caracteres).');
        }
        if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('El correo no tiene un formato válido.');
        }
        if (strlen($password) < 8) {
            throw new RuntimeException('La contraseña necesita al menos 8 caracteres.');
        }

        try {
            $st = Database::pdo()->prepare(
                "INSERT INTO usuarios (nombre, correo, password_hash, rol, estado) VALUES (?, ?, ?, 'usuario', 'activo')"
            );
            $st->execute([$nombre, $correo, password_hash($password, PASSWORD_DEFAULT)]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23505' || str_contains($e->getMessage(), 'Duplicate') || str_contains($e->getMessage(), '1062')) {
                throw new RuntimeException('Ese correo ya tiene una cuenta.');
            }
            throw $e;
        }

        $id = Database::ultimoId(Database::pdo());
        Session::iniciar();
        session_regenerate_id(true);
        Session::set('usuario_id', $id);
        self::$cargado = false;
        self::$cache = null;

        return ['id' => $id, 'nombre' => $nombre, 'correo' => $correo];
    }

    public static function salir(): void
    {
        Session::iniciar();
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
        self::$cargado = false;
        self::$cache = null;
    }
}
