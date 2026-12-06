<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Domain\Biblioteca\Biblioteca;

final class BibliotecaController
{
    public static function index(): never
    {
        $usuario = Auth::usuario();
        if ($usuario === null) {
            redirect('/entrar?volver=' . urlencode('/biblioteca'));
        }

        $documentos = Biblioteca::documentos($usuario['id']);
        require BASE_PATH . '/views/biblioteca.php';
        exit;
    }
}
