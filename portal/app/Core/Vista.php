<?php
declare(strict_types=1);

namespace TallerAbierto\Core;

final class Vista
{
    public static function render(string $plantilla, array $datos = []): void
    {
        $datos['csrf'] = Sesion::csrf();
        $datos['ruta'] = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $layout = $datos['layout'] ?? 'layout';
        unset($datos['layout']);
        $parametros = $datos;
        unset($datos);
        extract($parametros, EXTR_SKIP);
        ob_start();
        require dirname(__DIR__, 2) . '/views/' . $plantilla . '.php';
        $contenido = (string) ob_get_clean();
        require dirname(__DIR__, 2) . '/views/' . $layout . '.php';
    }

    public static function json(array $datos, int $codigo = 200): void
    {
        http_response_code($codigo);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
