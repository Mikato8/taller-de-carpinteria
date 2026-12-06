<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Repositories\PlanRepository;

final class PlanosController
{
    public static function index(): never
    {
        $usuario = Auth::usuario();
        if ($usuario === null) {
            redirect('/entrar?volver=' . urlencode('/planes'));
        }
        $planes = PlanRepository::listar($usuario['id']);
        require BASE_PATH . '/views/planos.php';
        exit;
    }

    public static function editor(): never
    {
        $usuario = Auth::usuario();
        if ($usuario === null) {
            redirect('/entrar?volver=' . urlencode('/planes/editor'));
        }
        $id = (int) ($_GET['id'] ?? 0);
        $plan = $id > 0 ? PlanRepository::cargar($usuario['id'], $id) : null;
        if ($id > 0 && $plan === null) {
            http_response_code(404);
            require BASE_PATH . '/views/404.php';
            exit;
        }
        require BASE_PATH . '/views/plano-editor.php';
        exit;
    }

    public static function publico(): never
    {
        $clave = preg_replace('/[^a-z0-9-]/', '', strtolower((string) ($_GET['clave'] ?? ''))) ?? '';
        $usuario = Auth::usuario();
        $plan = $clave !== '' ? PlanRepository::porClave($clave, $usuario['id'] ?? 0) : null;
        if ($plan === null) {
            http_response_code(404);
            require BASE_PATH . '/views/404.php';
            exit;
        }
        $puedeEditar = $usuario !== null
            && PlanRepository::cargar($usuario['id'], (int) $plan['id']) !== null;
        require BASE_PATH . '/views/plano.php';
        exit;
    }
}
