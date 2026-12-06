<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Domain\Catalogo;
use App\Domain\Diagnostico\Diagnostico;

final class DiagnosticoController
{
    public static function index(): never
    {
        $usuario = Auth::usuario();
        if ($usuario === null) {
            redirect('/entrar?volver=' . urlencode('/diagnostico'));
        }

        $materiales = Catalogo::materiales();
        $acabados = Diagnostico::acabados();
        require BASE_PATH . '/views/diagnostico.php';
        exit;
    }
}
