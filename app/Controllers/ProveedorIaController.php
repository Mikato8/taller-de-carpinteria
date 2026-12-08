<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Domain\IA\ProveedorIA;

final class ProveedorIaController
{
    public static function index(): never
    {
        $usuario = Auth::usuario();
        if ($usuario === null) {
            redirect('/entrar?volver=' . rawurlencode('/ia/proveedores'));
        }
        if (!Auth::esAdmin()) {
            http_response_code(403);
            require BASE_PATH . '/views/403.php';
            exit;
        }
        $proveedores = ProveedorIA::listar((int) $usuario['id']);
        $catalogo = ProveedorIA::catalogo();
        require BASE_PATH . '/views/proveedores-ia.php';
        exit;
    }
}
