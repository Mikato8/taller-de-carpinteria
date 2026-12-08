<?php

declare(strict_types=1);

use App\Controllers\Api\CalculoController;
use App\Controllers\Api\BibliotecaApiController;
use App\Controllers\Api\BocetoApiController;
use App\Controllers\Api\DiagnosticoApiController;
use App\Controllers\Api\PlanosApiController;
use App\Controllers\Api\RazonamientoApiController;
use App\Controllers\Api\ProveedorIaApiController;
use App\Controllers\Api\DisenoApiController;
use App\Controllers\AuthController;
use App\Controllers\BibliotecaController;
use App\Controllers\BocetoController;
use App\Controllers\DiagnosticoController;
use App\Controllers\PlantillasController;
use App\Controllers\PlanosController;
use App\Controllers\RazonamientoController;
use App\Controllers\OllamaController;
use App\Controllers\ProveedorIaController;
use App\Controllers\ConocimientoController;
use App\Controllers\DisenoController;
use App\Core\Database;
use App\Support\Neon;
use App\Support\Pdf;

require dirname(__DIR__) . '/app/bootstrap.php';

$ruta = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$ruta = '/' . trim($ruta, '/');
$metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';

header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('X-Frame-Options: SAMEORIGIN');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data: blob:; style-src 'self'; script-src 'self' 'wasm-unsafe-eval'; worker-src 'self' blob:; font-src 'self'; connect-src 'self'; base-uri 'none'; form-action 'self'");

/** @param array<string,mixed> $payload */
function responder(array $payload, int $codigo = 200): never
{
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    http_response_code($codigo);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function errorApi(string $codigo, string $mensaje, int $http): never
{
    responder(['ok' => false, 'error' => ['codigo' => $codigo, 'mensaje' => $mensaje]], $http);
}

try {
    if ($ruta === '/api/salud') {
        $salud = Database::salud();
        responder([
            'ok' => $salud['ok'],
            'app' => config('version'),
            'kernel' => config('kernel'),
            'php' => PHP_VERSION,
            'entorno' => config('entorno'),
            'db' => $salud,
            'hora' => (new DateTimeImmutable('now'))->format('c'),
        ], $salud['ok'] ? 200 : 503);
    }

    if ($ruta === '/api/v1/calcular') {
        if ($metodo !== 'POST') {
            header('Allow: POST');
            errorApi('METODO', 'Usa POST para calcular.', 405);
        }

        $cuerpo = (string) file_get_contents('php://input');
        if (strlen($cuerpo) > 4 * 1024 * 1024) {
            errorApi('GRANDE', 'La especificación es demasiado grande.', 413);
        }

        try {
            $entrada = json_decode($cuerpo, true, 32, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            errorApi('JSON', 'El cuerpo no es JSON válido.', 400);
        }
        if (!is_array($entrada)) {
            errorApi('JSON', 'El cuerpo debe ser un objeto JSON.', 400);
        }

        responder(['ok' => true, 'datos' => CalculoController::calcular($entrada)]);
    }

    if ($ruta === '/api/v1/ajustar') {
        if ($metodo !== 'POST') {
            header('Allow: POST');
            errorApi('METODO', 'Usa POST para ajustar al hueco.', 405);
        }
        $cuerpo = (string) file_get_contents('php://input');
        if (strlen($cuerpo) > 4 * 1024 * 1024) {
            errorApi('GRANDE', 'La especificación es demasiado grande.', 413);
        }
        try {
            $entrada = json_decode($cuerpo, true, 32, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            errorApi('JSON', 'El cuerpo no es JSON válido.', 400);
        }
        if (!is_array($entrada)) {
            errorApi('JSON', 'El cuerpo debe ser un objeto JSON.', 400);
        }
        responder(['ok' => true, 'datos' => CalculoController::ajustar($entrada)]);
    }

    if ($ruta === '/api/v1/catalogo') {
        responder(['ok' => true, 'datos' => CalculoController::catalogo()]);
    }

    if ($ruta === '/api/v1/pdf') {
        if ($metodo !== 'POST') {
            header('Allow: POST');
            errorApi('METODO', 'Usa POST para generar el PDF.', 405);
        }
        $cuerpo = (string) file_get_contents('php://input');
        if (strlen($cuerpo) > 4 * 1024 * 1024) {
            errorApi('GRANDE', 'La especificación es demasiado grande.', 413);
        }
        try {
            $entrada = json_decode($cuerpo, true, 32, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            errorApi('JSON', 'El cuerpo no es JSON válido.', 400);
        }
        if (!is_array($entrada) || !is_array($entrada['spec'] ?? null)) {
            errorApi('VALIDACION', 'Falta la especificación del diseño.', 422);
        }

        $nombre = trim((string) ($entrada['nombre'] ?? 'Mueble')) ?: 'Mueble';
        $imagen3d = null;
        if (isset($entrada['imagen_3d']) && is_string($entrada['imagen_3d'])) {
            $crudo = $entrada['imagen_3d'];
            if (preg_match('#^data:image/(png|jpeg);base64,#', $crudo, $coincidencia) === 1) {
                $coma = strpos($crudo, ',');
                $binario = $coma !== false ? base64_decode(substr($crudo, $coma + 1), true) : false;
                $mime = 'image/' . $coincidencia[1];
                $valido = is_string($binario) && strlen($binario) <= 3 * 1024 * 1024;
                if ($valido && $mime === 'image/png') {
                    $valido = str_starts_with($binario, "\x89PNG\r\n\x1a\n");
                } elseif ($valido && $mime === 'image/jpeg') {
                    $valido = str_starts_with($binario, "\xFF\xD8\xFF");
                }
                if ($valido) {
                    $temporal = tempnam(sys_get_temp_dir(), 'tallerabierto-3d-');
                    if ($temporal !== false) {
                        $rutaTemporal = $temporal . ($mime === 'image/png' ? '.png' : '.jpg');
                        if (rename($temporal, $rutaTemporal) && file_put_contents($rutaTemporal, $binario) !== false) {
                            $imagen3d = $rutaTemporal;
                        } else {
                            @unlink($temporal);
                            @unlink($rutaTemporal);
                        }
                    }
                }
            }
        }
        $datos = CalculoController::calcular($entrada['spec']);

        try {
            $pdf = Pdf::generar($datos, $nombre, $imagen3d);
        } catch (RuntimeException $e) {
            if ($imagen3d !== null) @unlink($imagen3d);
            errorApi('PDF', $e->getMessage(), 503);
        }
        if ($imagen3d !== null) @unlink($imagen3d);

        $slug = preg_replace('/[^a-z0-9]+/', '-', strtolower($nombre)) ?: 'mueble';
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="tallerabierto-' . $slug . '.pdf"');
        header('Content-Length: ' . strlen($pdf));
        header('Cache-Control: no-store');
        echo $pdf;
        exit;
    }

    if ($ruta === '/api/v1/neon/estado') {
        if ($metodo !== 'GET') {
            header('Allow: GET');
            errorApi('METODO', 'Usa GET para consultar el estado de Neon.', 405);
        }
        responder(['ok' => true, 'datos' => Neon::estado()]);
    }

    if ($ruta === '/api/v1/biblioteca') {
        if ($metodo !== 'GET') {
            header('Allow: GET');
            errorApi('METODO', 'Usa GET para listar tus documentos.', 405);
        }
        BibliotecaApiController::listar();
    }

    if ($ruta === '/api/v1/biblioteca/subir') {
        if ($metodo !== 'POST') {
            header('Allow: POST');
            errorApi('METODO', 'Usa POST para subir un documento.', 405);
        }
        BibliotecaApiController::subir();
    }

    if (preg_match('#^/api/v1/biblioteca/([0-9]+)$#', $ruta, $coincidencia) === 1) {
        if ($metodo !== 'DELETE') {
            header('Allow: DELETE');
            errorApi('METODO', 'Usa DELETE para borrar un documento.', 405);
        }
        BibliotecaApiController::eliminar((int) $coincidencia[1]);
    }

    if ($ruta === '/api/v1/bocetos') {
        if ($metodo !== 'GET') {
            header('Allow: GET');
            errorApi('METODO', 'Usa GET para listar tus bocetos.', 405);
        }
        BocetoApiController::listar();
    }

    if ($ruta === '/api/v1/bocetos/imagen') {
        if ($metodo !== 'POST') {
            header('Allow: POST');
            errorApi('METODO', 'Usa POST para subir la foto.', 405);
        }
        BocetoApiController::subirImagen();
    }

    if (preg_match('#^/api/v1/bocetos/([0-9]+)/imagen$#', $ruta, $coincidencia) === 1) {
        if ($metodo !== 'GET') {
            header('Allow: GET');
            errorApi('METODO', 'Usa GET para ver la imagen.', 405);
        }
        BocetoApiController::imagen((int) $coincidencia[1]);
    }

    if (preg_match('#^/api/v1/bocetos/([0-9]+)$#', $ruta, $coincidencia) === 1) {
        $id = (int) $coincidencia[1];
        if ($metodo === 'GET') {
            BocetoApiController::ver($id);
        }
        if ($metodo === 'PUT') {
            BocetoApiController::guardar($id);
        }
        if ($metodo === 'DELETE') {
            BocetoApiController::eliminar($id);
        }
        header('Allow: GET, PUT, DELETE');
        errorApi('METODO', 'Usa GET, PUT o DELETE.', 405);
    }

    if ($ruta === '/api/v1/diagnostico') {
        if ($metodo !== 'POST') {
            header('Allow: POST');
            errorApi('METODO', 'Usa POST para diagnosticar el proyecto.', 405);
        }
        DiagnosticoApiController::evaluar();
    }

    if ($ruta === '/api/v1/ia/consultar') {
        if ($metodo !== 'POST') {
            header('Allow: POST');
            errorApi('METODO', 'Usa POST para consultar la biblioteca.', 405);
        }
        BibliotecaApiController::consultar();
    }

    if ($ruta === '/api/v1/ia/imagen') {
        if ($metodo !== 'POST') {
            header('Allow: POST');
            errorApi('METODO', 'Usa POST para analizar una imagen.', 405);
        }
        BibliotecaApiController::imagen();
    }

    if ($ruta === '/api/v1/ia/feedback') {
        if ($metodo !== 'POST') {
            header('Allow: POST');
            errorApi('METODO', 'Usa POST para enviar feedback.', 405);
        }
        BibliotecaApiController::feedback();
    }

    if ($ruta === '/bocetos') {
        if ($metodo !== 'GET') {
            header('Allow: GET');
            errorApi('METODO', 'Usa GET para abrir tus bocetos.', 405);
        }
        BocetoController::lista();
    }

    if ($ruta === '/boceto') {
        if ($metodo !== 'GET') {
            header('Allow: GET');
            errorApi('METODO', 'Usa GET para abrir el editor de bocetos.', 405);
        }
        BocetoController::editor();
    }

    if ($ruta === '/api/v1/planes/preview') {
        if ($metodo !== 'POST') {
            header('Allow: POST');
            errorApi('METODO', 'Usa POST para previsualizar el plano.', 405);
        }
        PlanosApiController::preview();
    }

    if ($ruta === '/api/v1/planes') {
        if ($metodo === 'GET') {
            PlanosApiController::listar();
        }
        if ($metodo === 'POST') {
            PlanosApiController::guardar();
        }
        header('Allow: GET, POST');
        errorApi('METODO', 'Usa GET o POST.', 405);
    }

    if (preg_match('#^/api/v1/planes/([0-9]+)$#', $ruta, $coincidencia) === 1) {
        $id = (int) $coincidencia[1];
        if ($metodo === 'GET') {
            PlanosApiController::ver($id);
        }
        if ($metodo === 'DELETE') {
            PlanosApiController::eliminar($id);
        }
        header('Allow: GET, DELETE');
        errorApi('METODO', 'Usa GET o DELETE.', 405);
    }

    if ($ruta === '/conocimiento') {
        if ($metodo !== 'GET') {
            header('Allow: GET');
            errorApi('METODO', 'Usa GET para buscar conocimiento.', 405);
        }
        ConocimientoController::index();
    }

    if ($ruta === '/conocimiento/piezas') {
        if ($metodo !== 'GET') {
            header('Allow: GET');
            errorApi('METODO', 'Usa GET para ver piezas.', 405);
        }
        ConocimientoController::piezas();
    }

    if ($ruta === '/conocimiento/dimensiones') {
        if ($metodo !== 'GET') {
            header('Allow: GET');
            errorApi('METODO', 'Usa GET para ver dimensiones.', 405);
        }
        ConocimientoController::dimensiones();
    }

    if ($ruta === '/planes') {
        if ($metodo !== 'GET') {
            header('Allow: GET');
            errorApi('METODO', 'Usa GET para abrir tus planos.', 405);
        }
        PlanosController::index();
    }

    if ($ruta === '/planes/editor') {
        if ($metodo !== 'GET') {
            header('Allow: GET');
            errorApi('METODO', 'Usa GET para abrir el editor.', 405);
        }
        PlanosController::editor();
    }

    if ($ruta === '/planes/desde-dimensiones') {
        if ($metodo !== 'POST') {
            header('Allow: POST');
            errorApi('METODO', 'Usa POST para crear el borrador.', 405);
        }
        PlanosController::desdeDimensiones();
    }

    if ($ruta === '/planes/desde-piezas') {
        if ($metodo !== 'POST') {
            header('Allow: POST');
            errorApi('METODO', 'Usa POST para crear el borrador.', 405);
        }
        PlanosController::desdePiezas();
    }

    if ($ruta === '/plano') {
        if ($metodo !== 'GET') {
            header('Allow: GET');
            errorApi('METODO', 'Usa GET para abrir el plano.', 405);
        }
        PlanosController::publico();
    }

    if ($ruta === '/api/v1/razonar') {
        if ($metodo !== 'POST') {
            header('Allow: POST');
            errorApi('METODO', 'Usa POST para razonar un diseño.', 405);
        }
        RazonamientoApiController::razonar();
    }

    if ($ruta === '/api/v1/razonar/crear') {
        if ($metodo !== 'POST') {
            header('Allow: POST');
            errorApi('METODO', 'Usa POST para guardar el plano.', 405);
        }
        RazonamientoApiController::crear();
    }

    if ($ruta === '/api/v1/razonar/vision') {
        if ($metodo !== 'POST') {
            header('Allow: POST');
            errorApi('METODO', 'Usa POST para analizar una imagen.', 405);
        }
        RazonamientoApiController::vision();
    }

    if ($ruta === '/api/v1/razonar/solicitar') {
        if ($metodo !== 'POST') {
            header('Allow: POST');
            errorApi('METODO', 'Usa POST para solicitar conocimiento.', 405);
        }
        RazonamientoApiController::solicitar();
    }

    if ($ruta === '/ia/proveedores') {
        if ($metodo !== 'GET') {
            header('Allow: GET');
            errorApi('METODO', 'Usa GET para abrir proveedores.', 405);
        }
        ProveedorIaController::index();
    }

    if ($ruta === '/api/v1/ia/proveedores') {
        if ($metodo !== 'POST') {
            header('Allow: POST');
            errorApi('METODO', 'Usa POST para guardar un proveedor.', 405);
        }
        ProveedorIaApiController::guardar();
    }

    if (preg_match('#^/api/v1/ia/proveedores/([0-9]+)/probar$#', $ruta, $m) === 1) {
        if ($metodo !== 'POST') {
            header('Allow: POST');
            errorApi('METODO', 'Usa POST para probar el proveedor.', 405);
        }
        ProveedorIaApiController::probar((int) $m[1]);
    }

    if (preg_match('#^/api/v1/ia/proveedores/([0-9]+)/activar$#', $ruta, $m) === 1) {
        if ($metodo !== 'POST') {
            header('Allow: POST');
            errorApi('METODO', 'Usa POST para activar el proveedor.', 405);
        }
        ProveedorIaApiController::activar((int) $m[1]);
    }

    if (preg_match('#^/api/v1/ia/proveedores/([0-9]+)$#', $ruta, $m) === 1) {
        if ($metodo !== 'DELETE') {
            header('Allow: DELETE');
            errorApi('METODO', 'Usa DELETE para eliminar el proveedor.', 405);
        }
        ProveedorIaApiController::eliminar((int) $m[1]);
    }

    if ($ruta === '/ollama') {
        if ($metodo !== 'GET') {
            header('Allow: GET');
            errorApi('METODO', 'Usa GET para abrir la guía de Ollama.', 405);
        }
        OllamaController::index();
    }

    if ($ruta === '/razonar') {
        if ($metodo !== 'GET') {
            header('Allow: GET');
            errorApi('METODO', 'Usa GET para abrir el razonador.', 405);
        }
        RazonamientoController::index();
    }

    if ($ruta === '/plantillas') {
        if ($metodo !== 'GET') {
            header('Allow: GET');
            errorApi('METODO', 'Usa GET para ver las plantillas.', 405);
        }
        PlantillasController::index();
    }

    if ($ruta === '/plantilla') {
        if ($metodo !== 'GET') {
            header('Allow: GET');
            errorApi('METODO', 'Usa GET para abrir una plantilla.', 405);
        }
        PlantillasController::editor();
    }

    if ($ruta === '/diagnostico') {
        if ($metodo !== 'GET') {
            header('Allow: GET');
            errorApi('METODO', 'Usa GET para abrir el diagnóstico.', 405);
        }
        DiagnosticoController::index();
    }

    if ($ruta === '/biblioteca') {
        if ($metodo !== 'GET') {
            header('Allow: GET');
            errorApi('METODO', 'Usa GET para abrir la biblioteca.', 405);
        }
        BibliotecaController::index();
    }

    if ($ruta === '/api/v1/disenos') {
        if ($metodo === 'GET') {
            DisenoApiController::listar();
        }
        if ($metodo === 'POST') {
            DisenoApiController::guardar();
        }
        header('Allow: GET, POST');
        errorApi('METODO', 'Usa GET o POST.', 405);
    }

    if (preg_match('#^/api/v1/disenos/([0-9]+)$#', $ruta, $coincidencia) === 1) {
        if ($metodo !== 'GET') {
            header('Allow: GET');
            errorApi('METODO', 'Usa GET para abrir un diseño.', 405);
        }
        DisenoApiController::ver((int) $coincidencia[1]);
    }

    if ($ruta === '/entrar') {
        AuthController::entrar();
    }

    if ($ruta === '/registro') {
        AuthController::registro();
    }

    if ($ruta === '/salir') {
        AuthController::salir();
    }

    if ($ruta === '/mis-disenos') {
        DisenoController::misDisenos();
    }

    if ($ruta === '/disenador') {
        DisenoController::disenador();
    }

    if ($ruta === '/') {
        $salud = Database::salud();
        require dirname(__DIR__) . '/views/landing.php';
        exit;
    }

    http_response_code(404);
    require dirname(__DIR__) . '/views/404.php';
} catch (InvalidArgumentException $e) {
    errorApi('VALIDACION', $e->getMessage(), 422);
} catch (Throwable $e) {
    error_log('web: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    errorApi('INTERNO', 'No se pudo completar el cálculo. Revisa los datos e intenta de nuevo.', 500);
}
