<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;

final class RazonamientoController
{
    public static function index(): never
    {
        $usuario = Auth::usuario();
        require BASE_PATH . '/views/razonar.php';
        exit;
    }
}
