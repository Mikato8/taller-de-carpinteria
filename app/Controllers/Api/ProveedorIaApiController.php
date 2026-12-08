<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Auth;
use App\Core\Csrf;
use App\Domain\IA\ProveedorIA;
use InvalidArgumentException;
use JsonException;
use RuntimeException;

final class ProveedorIaApiController
{
    public static function guardar(): never
    {
        $usuario = self::usuario();
        $datos = self::cuerpo();
        try {
            $id = ProveedorIA::guardar(
                (int) $usuario['id'],
                (string) ($datos['proveedor'] ?? ''),
                (string) ($datos['etiqueta'] ?? ''),
                (string) ($datos['modelo'] ?? ''),
                (string) ($datos['api_key'] ?? ''),
                (bool) ($datos['activo'] ?? true),
                (string) ($datos['base_url'] ?? '')
            );
        } catch (InvalidArgumentException | RuntimeException $e) {
            errorApi('PROVEEDOR', $e->getMessage(), 422);
        }
        responder(['ok' => true, 'datos' => ['id' => $id]]);
    }

    public static function probar(int $id): never
    {
        $usuario = self::usuario();
        try {
            $texto = ProveedorIA::probar((int) $usuario['id'], $id);
        } catch (RuntimeException | InvalidArgumentException $e) {
            errorApi('PROVEEDOR', $e->getMessage(), 422);
        }
        responder(['ok' => true, 'datos' => ['respuesta' => $texto]]);
    }

    public static function activar(int $id): never
    {
        $usuario = self::usuario();
        try {
            ProveedorIA::activar((int) $usuario['id'], $id);
        } catch (RuntimeException $e) {
            errorApi('PROVEEDOR', $e->getMessage(), 404);
        }
        responder(['ok' => true]);
    }

    public static function eliminar(int $id): never
    {
        $usuario = self::usuario();
        ProveedorIA::eliminar((int) $usuario['id'], $id);
        responder(['ok' => true]);
    }

    /** @return array{id:int,nombre:string} */
    private static function usuario(): array
    {
        $usuario = Auth::usuario();
        if ($usuario === null) {
            errorApi('AUTH', 'Inicia sesión para administrar proveedores.', 401);
        }
        if (($usuario['rol'] ?? '') !== 'admin') {
            errorApi('AUTH', 'Solo el administrador puede configurar proveedores de IA.', 403);
        }
        if (!Csrf::valido($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
            errorApi('CSRF', 'La sesión expiró. Recarga la página.', 419);
        }
        return $usuario;
    }

    /** @return array<string,mixed> */
    private static function cuerpo(): array
    {
        $cuerpo = (string) file_get_contents('php://input');
        if (strlen($cuerpo) > 65536) {
            errorApi('GRANDE', 'La petición es demasiado grande.', 413);
        }
        try {
            $datos = json_decode($cuerpo, true, 16, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            errorApi('JSON', 'El cuerpo no es JSON válido.', 400);
        }
        return is_array($datos) ? $datos : [];
    }
}
