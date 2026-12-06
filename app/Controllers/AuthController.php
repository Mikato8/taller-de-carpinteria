<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use RuntimeException;

final class AuthController
{
    public static function entrar(): never
    {
        if (Auth::usuario() !== null) {
            redirect('/mis-disenos');
        }

        $error = null;
        $correo = '';
        $volver = (string) ($_GET['volver'] ?? $_POST['volver'] ?? '/mis-disenos');

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            if (!Csrf::valido($_POST['_csrf'] ?? null)) {
                http_response_code(419);
                $error = 'La sesión expiró. Intenta de nuevo.';
            } else {
                $correo = trim((string) ($_POST['correo'] ?? ''));
                $password = (string) ($_POST['password'] ?? '');
                if (Auth::intentar($correo, $password)) {
                    redirect(rutaSegura($volver));
                }
                $error = 'Correo o contraseña incorrectos.';
            }
        }

        require BASE_PATH . '/views/auth/entrar.php';
        exit;
    }

    public static function registro(): never
    {
        if (Auth::usuario() !== null) {
            redirect('/mis-disenos');
        }

        $error = null;
        $nombre = '';
        $correo = '';
        $volver = (string) ($_GET['volver'] ?? $_POST['volver'] ?? '/disenador');

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            if (!Csrf::valido($_POST['_csrf'] ?? null)) {
                http_response_code(419);
                $error = 'La sesión expiró. Intenta de nuevo.';
            } else {
                $nombre = trim((string) ($_POST['nombre'] ?? ''));
                $correo = trim((string) ($_POST['correo'] ?? ''));
                $password = (string) ($_POST['password'] ?? '');
                try {
                    Auth::registrar($nombre, $correo, $password);
                    redirect(rutaSegura($volver));
                } catch (RuntimeException $e) {
                    $error = $e->getMessage();
                }
            }
        }

        require BASE_PATH . '/views/auth/registro.php';
        exit;
    }

    public static function salir(): never
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST' || !Csrf::valido($_POST['_csrf'] ?? null)) {
            redirect('/');
        }
        Auth::salir();
        redirect('/');
    }
}
