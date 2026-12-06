<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Auth;
use App\Core\Csrf;
use App\Domain\Biblioteca\Asistente;
use App\Domain\Biblioteca\Biblioteca;
use InvalidArgumentException;
use JsonException;
use RuntimeException;

final class BibliotecaApiController
{
    public static function listar(): never
    {
        $usuario = self::usuario();
        responder(['ok' => true, 'datos' => Biblioteca::documentos($usuario['id'])]);
    }

    public static function subir(): never
    {
        $usuario = self::usuario();
        self::csrf();

        $archivo = $_FILES['archivo'] ?? null;
        if (!is_array($archivo)) {
            errorApi('ARCHIVO', 'Selecciona un archivo para subir.', 422);
        }

        try {
            $documento = Biblioteca::subir($usuario['id'], $archivo);
        } catch (InvalidArgumentException | RuntimeException $e) {
            errorApi('BIBLIOTECA', $e->getMessage(), 422);
        }

        responder(['ok' => true, 'datos' => $documento], 201);
    }

    public static function eliminar(int $documentoId): never
    {
        $usuario = self::usuario();
        self::csrf();

        try {
            Biblioteca::eliminar($usuario['id'], $documentoId);
        } catch (InvalidArgumentException $e) {
            errorApi('BIBLIOTECA', $e->getMessage(), 404);
        }

        responder(['ok' => true, 'datos' => ['id' => $documentoId]]);
    }

    public static function consultar(): never
    {
        $usuario = self::usuario();
        $datos = self::cuerpo();
        $pregunta = trim((string) ($datos['pregunta'] ?? ''));

        try {
            $resultado = Asistente::consultar($usuario['id'], $pregunta);
        } catch (InvalidArgumentException $e) {
            errorApi('PREGUNTA', $e->getMessage(), 422);
        }

        responder(['ok' => true, 'datos' => $resultado]);
    }

    public static function feedback(): never
    {
        $usuario = self::usuario();
        self::csrf();
        $datos = self::cuerpo();

        $eventoId = (int) ($datos['evento_id'] ?? 0);
        if ($eventoId <= 0) {
            errorApi('EVENTO', 'Falta el evento de la consulta.', 422);
        }
        if (!array_key_exists('util', $datos)) {
            errorApi('UTIL', 'Indica si la respuesta fue útil.', 422);
        }

        try {
            $resultado = Asistente::feedback(
                $usuario['id'],
                $eventoId,
                (bool) $datos['util'],
                (string) ($datos['correccion'] ?? '')
            );
        } catch (InvalidArgumentException $e) {
            errorApi('FEEDBACK', $e->getMessage(), 422);
        }

        responder(['ok' => true, 'datos' => $resultado]);
    }

    /** @return array{id:int,nombre:string} */
    private static function usuario(): array
    {
        $usuario = Auth::usuario();
        if ($usuario === null) {
            errorApi('AUTH', 'Inicia sesión para usar la biblioteca.', 401);
        }
        return $usuario;
    }

    private static function csrf(): void
    {
        if (!Csrf::valido($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
            errorApi('CSRF', 'La sesión expiró. Recarga la página.', 419);
        }
    }

    /** @return array<string,mixed> */
    private static function cuerpo(): array
    {
        $cuerpo = (string) file_get_contents('php://input');
        if (strlen($cuerpo) > 65536) {
            errorApi('GRANDE', 'La solicitud es demasiado grande.', 413);
        }
        try {
            $datos = json_decode($cuerpo, true, 32, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            errorApi('JSON', 'El cuerpo no es JSON válido.', 400);
        }
        if (!is_array($datos)) {
            errorApi('JSON', 'El cuerpo debe ser un objeto JSON.', 400);
        }
        return $datos;
    }
}
