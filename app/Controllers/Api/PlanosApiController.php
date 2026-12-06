<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Auth;
use App\Core\Csrf;
use App\Domain\Planos\PlanEngine;
use App\Repositories\PlanRepository;
use InvalidArgumentException;
use JsonException;

final class PlanosApiController
{
    public static function listar(): never
    {
        $usuario = self::usuario();
        responder(['ok' => true, 'datos' => PlanRepository::listar($usuario['id'])]);
    }

    public static function ver(int $id): never
    {
        $usuario = self::usuario();
        $plan = PlanRepository::cargar($usuario['id'], $id);
        if ($plan === null) {
            errorApi('NO_ENCONTRADO', 'Ese plano no existe o no te pertenece.', 404);
        }
        responder(['ok' => true, 'datos' => $plan]);
    }

    public static function guardar(): never
    {
        $usuario = self::usuario();
        self::csrf();
        $datos = self::cuerpo();

        $definicion = $datos['definicion'] ?? null;
        if (!is_array($definicion)) {
            errorApi('PLANO', 'Falta la definición del plano.', 422);
        }
        $id = isset($datos['id']) && (int) $datos['id'] > 0 ? (int) $datos['id'] : null;
        $publico = (bool) ($datos['publico'] ?? false);

        try {
            $resultado = PlanRepository::guardar($usuario['id'], $id, $definicion, $publico);
        } catch (InvalidArgumentException $e) {
            errorApi('PLANO', $e->getMessage(), 422);
        }

        responder(['ok' => true, 'datos' => $resultado], $id === null ? 201 : 200);
    }

    public static function preview(): never
    {
        $datos = self::cuerpo();
        $definicion = $datos['definicion'] ?? null;
        if (!is_array($definicion)) {
            errorApi('PLANO', 'Falta la definición del plano.', 422);
        }
        $parametros = is_array($datos['parametros'] ?? null) ? $datos['parametros'] : [];

        try {
            $paquete = PlanEngine::calcular($definicion, $parametros);
        } catch (InvalidArgumentException $e) {
            errorApi('PLANO', $e->getMessage(), 422);
        }

        responder(['ok' => true, 'datos' => $paquete]);
    }

    public static function eliminar(int $id): never
    {
        $usuario = self::usuario();
        self::csrf();
        try {
            PlanRepository::eliminar($usuario['id'], $id);
        } catch (InvalidArgumentException $e) {
            errorApi('PLANO', $e->getMessage(), 404);
        }
        responder(['ok' => true, 'datos' => ['id' => $id]]);
    }

    /** @return array{id:int,nombre:string} */
    private static function usuario(): array
    {
        $usuario = Auth::usuario();
        if ($usuario === null) {
            errorApi('AUTH', 'Inicia sesión para editar planos.', 401);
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
        if (strlen($cuerpo) > 262144) {
            errorApi('GRANDE', 'El plano es demasiado grande.', 413);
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
