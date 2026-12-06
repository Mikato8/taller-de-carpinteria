<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Repositories\DisenoRepository;

final class DisenoController
{
    public static function misDisenos(): never
    {
        $usuario = Auth::usuario();
        if ($usuario === null) {
            redirect('/entrar?volver=' . urlencode('/mis-disenos'));
        }

        $disenos = DisenoRepository::listar($usuario['id']);
        require BASE_PATH . '/views/mis-disenos.php';
        exit;
    }

    public static function disenador(): never
    {
        $id = (int) ($_GET['id'] ?? 0);
        $usuario = Auth::usuario();

        if ($id > 0) {
            if ($usuario === null) {
                redirect('/entrar?volver=' . urlencode('/disenador?id=' . $id));
            }
            if (DisenoRepository::cargar($usuario['id'], $id) === null) {
                http_response_code(404);
                require BASE_PATH . '/views/404.php';
                exit;
            }
        }

        require BASE_PATH . '/views/disenador.php';
        exit;
    }
}
