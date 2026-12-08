<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Domain\Conocimiento\Conocimiento;

final class ConocimientoController
{
    public static function index(): never
    {
        $q = trim((string) ($_GET['q'] ?? ''));
        $resultados = Conocimiento::buscar($q, 10);
        $estadisticas = Conocimiento::estadisticas();
        $usuario = Auth::usuario();
        require BASE_PATH . '/views/conocimiento.php';
        exit;
    }

    public static function piezas(): never
    {
        $q = trim((string) ($_GET['q'] ?? ''));
        $filas = Conocimiento::piezas($q, 200);
        $estadisticas = Conocimiento::estadisticas();
        $usuario = Auth::usuario();
        require BASE_PATH . '/views/piezas.php';
        exit;
    }

    public static function dimensiones(): never
    {
        $q = trim((string) ($_GET['q'] ?? ''));
        $tipo = trim((string) ($_GET['tipo'] ?? ''));
        if (!in_array($tipo, ['', 'ancho', 'alto', 'fondo', 'largo', 'espesor', 'diametro', 'otro'], true)) {
            $tipo = '';
        }
        $filas = Conocimiento::dimensiones($q, $tipo, 200);
        $estadisticas = Conocimiento::estadisticas();
        $usuario = Auth::usuario();
        require BASE_PATH . '/views/dimensiones.php';
        exit;
    }
}
