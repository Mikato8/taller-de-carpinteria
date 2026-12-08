<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Csrf;
use App\Domain\Razonamiento\Disenador;
use App\Domain\Razonamiento\ModeloVision;
use App\Repositories\PlanRepository;
use InvalidArgumentException;
use JsonException;

final class RazonamientoApiController
{
    public static function razonar(): never
    {
        $datos = self::cuerpo();
        $peticion = trim((string) ($datos['peticion'] ?? ''));
        $usuario = Auth::usuario();
        $respuestas = is_array($datos['respuestas'] ?? null) ? $datos['respuestas'] : [];
        $omitir = (bool) ($datos['omitir_preguntas'] ?? false);
        $contextoImagen = mb_substr(trim((string) ($datos['texto_ocr'] ?? '')), 0, 6000);
        $contextoVision = mb_substr(trim((string) ($datos['contexto_vision'] ?? '')), 0, 1600);
        try {
            $resultado = Disenador::razonar($peticion, $usuario['id'] ?? null, $respuestas, $omitir, $contextoImagen, $contextoVision);
        } catch (InvalidArgumentException $e) {
            errorApi('RAZONAMIENTO', $e->getMessage(), 422);
        }
        responder(['ok' => true, 'datos' => $resultado]);
    }

    public static function vision(): never
    {
        if (!Csrf::valido($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
            errorApi('CSRF', 'La sesión expiró. Recarga la página.', 419);
        }
        $archivo = $_FILES['imagen'] ?? null;
        if (!is_array($archivo) || (int) ($archivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            errorApi('IMAGEN', 'Selecciona una imagen para analizar.', 422);
        }
        $bytes = (int) ($archivo['size'] ?? 0);
        if ($bytes <= 0 || $bytes > 10 * 1024 * 1024) {
            errorApi('IMAGEN', 'La imagen debe pesar entre 1 byte y 10 MB.', 422);
        }
        $info = @getimagesize((string) $archivo['tmp_name']);
        if ($info === false || !in_array((string) ($info['mime'] ?? ''), ['image/png', 'image/jpeg', 'image/webp'], true)) {
            errorApi('IMAGEN', 'Usa PNG, JPG o WebP.', 422);
        }
        $base64 = base64_encode((string) file_get_contents((string) $archivo['tmp_name']));
        try {
            $descripcion = ModeloVision::describir($base64);
        } catch (\RuntimeException $e) {
            errorApi('VISION', $e->getMessage(), 503);
        }
        responder(['ok' => true, 'datos' => ['descripcion' => $descripcion]]);
    }

    public static function solicitar(): never
    {
        if (!Csrf::valido($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
            errorApi('CSRF', 'La sesión expiró. Recarga la página.', 419);
        }
        $datos = self::cuerpo();
        $peticion = trim((string) ($datos['peticion'] ?? ''));
        $objeto = trim((string) ($datos['objeto'] ?? ''));
        $temas = is_array($datos['temas'] ?? null) ? array_values(array_filter(array_map('strval', $datos['temas']))) : [];
        if (mb_strlen($peticion) < 5) {
            errorApi('SOLICITUD', 'Falta la petición original.', 422);
        }
        $usuario = Auth::usuario();
        $pdo = Database::pdo();
        $pdo->prepare(
            'INSERT INTO solicitudes_conocimiento (usuario_id, peticion, objeto, temas_json)
             VALUES (?, ?, ?, ?)'
        )->execute([
            $usuario['id'] ?? null,
            mb_substr($peticion, 0, 2000),
            mb_substr($objeto, 0, 160),
            json_encode(array_slice($temas, 0, 10), JSON_UNESCAPED_UNICODE),
        ]);
        responder(['ok' => true, 'datos' => ['id' => Database::ultimoId($pdo), 'mensaje' => 'Solicitud registrada. Cuando subas o se agregue un libro sobre el tema, el razonador podrá usarlo.']], 201);
    }

    public static function crear(): never
    {
        $usuario = Auth::usuario();
        if ($usuario === null) {
            errorApi('AUTH', 'Inicia sesión para guardar el plano.', 401);
        }
        if (!Csrf::valido($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
            errorApi('CSRF', 'La sesión expiró. Recarga la página.', 419);
        }
        $datos = self::cuerpo();
        $definicion = $datos['definicion'] ?? null;
        if (!is_array($definicion)) {
            errorApi('PLANO', 'Falta la definición generada.', 422);
        }
        try {
            $guardado = PlanRepository::guardar($usuario['id'], null, $definicion, false);
        } catch (InvalidArgumentException $e) {
            errorApi('PLANO', $e->getMessage(), 422);
        }
        responder(['ok' => true, 'datos' => ['id' => $guardado['id'], 'url' => '/planes/editor?id=' . $guardado['id']]]);
    }

    /** @return array<string,mixed> */
    private static function cuerpo(): array
    {
        $cuerpo = (string) file_get_contents('php://input');
        if (strlen($cuerpo) > 131072) {
            errorApi('GRANDE', 'La petición es demasiado grande.', 413);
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
