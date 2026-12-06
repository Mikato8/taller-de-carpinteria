<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Controllers\Api\CalculoController;
use App\Core\Auth;
use App\Core\Csrf;
use App\Repositories\DisenoRepository;
use JsonException;

final class DisenoApiController
{
    public static function guardar(): never
    {
        $usuario = Auth::usuario();
        if ($usuario === null) {
            errorApi('AUTH', 'Inicia sesión para guardar el diseño.', 401);
        }
        if (!Csrf::valido($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
            errorApi('CSRF', 'La sesión expiró. Recarga la página.', 419);
        }

        $cuerpo = (string) file_get_contents('php://input');
        if (strlen($cuerpo) > 131072) {
            errorApi('GRANDE', 'El diseño es demasiado grande.', 413);
        }

        try {
            $datos = json_decode($cuerpo, true, 32, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            errorApi('JSON', 'El cuerpo no es JSON válido.', 400);
        }
        if (!is_array($datos)) {
            errorApi('JSON', 'El cuerpo debe ser un objeto JSON.', 400);
        }

        $nombre = trim((string) ($datos['nombre'] ?? ''));
        if ($nombre === '' || mb_strlen($nombre) > 160) {
            errorApi('VALIDACION', 'Ponle un nombre al diseño (1 a 160 caracteres).', 422);
        }

        $spec = $datos['spec'] ?? null;
        if (!is_array($spec)) {
            errorApi('VALIDACION', 'Falta la especificación del diseño.', 422);
        }

        $paquete = CalculoController::calcular($spec);
        $id = isset($datos['id']) && (int) $datos['id'] > 0 ? (int) $datos['id'] : null;

        $resultado = DisenoRepository::guardar(
            $usuario['id'],
            $nombre,
            $paquete['spec'],
            $paquete,
            $id
        );

        responder([
            'ok' => true,
            'datos' => [
                'id' => $resultado['id'],
                'version' => $resultado['version'],
                'nombre' => $nombre,
            ],
        ], $id === null ? 201 : 200);
    }

    public static function listar(): never
    {
        $usuario = Auth::usuario();
        if ($usuario === null) {
            errorApi('AUTH', 'Inicia sesión para ver tus diseños.', 401);
        }

        responder(['ok' => true, 'datos' => DisenoRepository::listar($usuario['id'])]);
    }

    public static function ver(int $id): never
    {
        $usuario = Auth::usuario();
        if ($usuario === null) {
            errorApi('AUTH', 'Inicia sesión para abrir el diseño.', 401);
        }

        $diseno = DisenoRepository::cargar($usuario['id'], $id);
        if ($diseno === null) {
            errorApi('NO_ENCONTRADO', 'Ese diseño no existe o no te pertenece.', 404);
        }

        responder(['ok' => true, 'datos' => $diseno]);
    }
}
