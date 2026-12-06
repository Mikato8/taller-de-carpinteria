<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Domain\Catalogo;
use App\Domain\Plantillas\Catalogo as Plantillas;

final class PlantillasController
{
    public static function index(): never
    {
        $plantillas = Plantillas::listar();
        $usuario = Auth::usuario();
        require BASE_PATH . '/views/plantillas.php';
        exit;
    }

    public static function editor(): never
    {
        $clave = preg_replace('/[^a-z0-9-]/', '', strtolower((string) ($_GET['clave'] ?? ''))) ?? '';
        $definicion = Plantillas::definicion($clave);
        if ($definicion === null) {
            http_response_code(404);
            require BASE_PATH . '/views/404.php';
            exit;
        }

        $usuario = Auth::usuario();
        $materiales = Catalogo::materiales();
        $acabados = [
            'barniz-agua' => 'Barniz al agua',
            'barniz-solvente' => 'Barniz solvente',
            'laca' => 'Laca',
            'aceite' => 'Aceite',
            'sin-acabado' => 'Sin acabado',
        ];
        require BASE_PATH . '/views/plantilla.php';
        exit;
    }
}
