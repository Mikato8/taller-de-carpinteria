<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Domain\Boceto\Boceto;

final class BocetoController
{
    public static function lista(): never
    {
        $usuario = Auth::usuario();
        if ($usuario === null) {
            redirect('/entrar?volver=' . urlencode('/bocetos'));
        }
        $bocetos = Boceto::listar($usuario['id']);
        require BASE_PATH . '/views/bocetos.php';
        exit;
    }

    public static function editor(): never
    {
        $usuario = Auth::usuario();
        if ($usuario === null) {
            redirect('/entrar?volver=' . urlencode('/boceto'));
        }

        $id = (int) ($_GET['id'] ?? 0);
        $boceto = null;
        if ($id > 0) {
            $boceto = Boceto::cargar($usuario['id'], $id);
            if ($boceto === null) {
                http_response_code(404);
                require BASE_PATH . '/views/404.php';
                exit;
            }
        }

        require BASE_PATH . '/views/boceto.php';
        exit;
    }
}
