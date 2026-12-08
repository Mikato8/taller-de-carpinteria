<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;

final class OllamaController
{
    public static function index(): never
    {
        $usuario = Auth::usuario();
        require BASE_PATH . '/views/ollama.php';
        exit;
    }
}
