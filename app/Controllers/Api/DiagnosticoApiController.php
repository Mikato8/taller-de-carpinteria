<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Auth;
use App\Core\Csrf;
use App\Domain\Diagnostico\Diagnostico;
use InvalidArgumentException;
use JsonException;

final class DiagnosticoApiController
{
    public static function evaluar(): never
    {
        $usuario = Auth::usuario();
        if ($usuario === null) {
            errorApi('AUTH', 'Inicia sesión para diagnosticar el proyecto.', 401);
        }
        if (!Csrf::valido($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
            errorApi('CSRF', 'La sesión expiró. Recarga la página.', 419);
        }

        $cuerpo = (string) file_get_contents('php://input');
        if (strlen($cuerpo) > 65536) {
            errorApi('GRANDE', 'La descripción es demasiado grande.', 413);
        }
        try {
            $datos = json_decode($cuerpo, true, 32, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            errorApi('JSON', 'El cuerpo no es JSON válido.', 400);
        }
        if (!is_array($datos)) {
            errorApi('JSON', 'El cuerpo debe ser un objeto JSON.', 400);
        }

        try {
            $diagnostico = Diagnostico::evaluar($usuario['id'], $datos);
        } catch (InvalidArgumentException $e) {
            errorApi('DIAGNOSTICO', $e->getMessage(), 422);
        }

        responder(['ok' => true, 'datos' => $diagnostico]);
    }
}
