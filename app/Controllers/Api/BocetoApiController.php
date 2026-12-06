<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Auth;
use App\Core\Csrf;
use App\Domain\Boceto\Boceto;
use InvalidArgumentException;
use JsonException;
use RuntimeException;

final class BocetoApiController
{
    public static function listar(): never
    {
        $usuario = self::usuario();
        responder(['ok' => true, 'datos' => Boceto::listar($usuario['id'])]);
    }

    public static function subirImagen(): never
    {
        $usuario = self::usuario();
        self::csrf();

        $archivo = $_FILES['imagen'] ?? null;
        if (!is_array($archivo)) {
            errorApi('IMAGEN', 'Selecciona una foto de referencia.', 422);
        }

        try {
            $boceto = Boceto::subirImagen($usuario['id'], $archivo);
        } catch (InvalidArgumentException | RuntimeException $e) {
            errorApi('BOCETO', $e->getMessage(), 422);
        }

        responder(['ok' => true, 'datos' => $boceto], 201);
    }

    public static function ver(int $id): never
    {
        $usuario = self::usuario();
        $boceto = Boceto::cargar($usuario['id'], $id);
        if ($boceto === null) {
            errorApi('NO_ENCONTRADO', 'Ese boceto no existe o no te pertenece.', 404);
        }
        responder(['ok' => true, 'datos' => $boceto]);
    }

    public static function guardar(int $id): never
    {
        $usuario = self::usuario();
        self::csrf();

        $cuerpo = (string) file_get_contents('php://input');
        if (strlen($cuerpo) > 262144) {
            errorApi('GRANDE', 'El boceto es demasiado grande.', 413);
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
            $boceto = Boceto::guardar($usuario['id'], $id, $datos);
        } catch (InvalidArgumentException $e) {
            errorApi('BOCETO', $e->getMessage(), 422);
        }

        responder(['ok' => true, 'datos' => $boceto]);
    }

    public static function eliminar(int $id): never
    {
        $usuario = self::usuario();
        self::csrf();

        try {
            Boceto::eliminar($usuario['id'], $id);
        } catch (InvalidArgumentException $e) {
            errorApi('NO_ENCONTRADO', $e->getMessage(), 404);
        }

        responder(['ok' => true, 'datos' => ['id' => $id]]);
    }

    public static function imagen(int $id): never
    {
        $usuario = self::usuario();
        $imagen = Boceto::imagen($usuario['id'], $id);
        if ($imagen === null) {
            http_response_code(404);
            header('Content-Type: text/plain; charset=utf-8');
            echo 'Imagen no encontrada.';
            exit;
        }

        header('Content-Type: ' . $imagen['mime']);
        header('Content-Length: ' . (string) filesize($imagen['ruta']));
        header('Cache-Control: private, max-age=3600');
        readfile($imagen['ruta']);
        exit;
    }

    /** @return array{id:int,nombre:string} */
    private static function usuario(): array
    {
        $usuario = Auth::usuario();
        if ($usuario === null) {
            errorApi('AUTH', 'Inicia sesión para usar los bocetos.', 401);
        }
        return $usuario;
    }

    private static function csrf(): void
    {
        if (!Csrf::valido($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
            errorApi('CSRF', 'La sesión expiró. Recarga la página.', 419);
        }
    }
}
