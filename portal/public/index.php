<?php
declare(strict_types=1);

use TallerAbierto\Core\Correo;
use TallerAbierto\Core\Db;
use TallerAbierto\Core\Env;
use TallerAbierto\Core\Sesion;
use TallerAbierto\Core\Texto;
use TallerAbierto\Core\Vista;
use TallerAbierto\Portal\Repositorio;

require dirname(__DIR__) . '/app/autoload.php';

Env::cargar();
Sesion::iniciar();

$ruta = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$repo = new Repositorio();

// Servidor embebido de PHP: deja pasar archivos estáticos
if (PHP_SAPI === 'cli-server') {
    $archivo = __DIR__ . $ruta;
    if ($ruta !== '/' && is_file($archivo)) {
        return false;
    }
}

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
$indexable = seo_indexable() && !str_starts_with($ruta, '/admin') && !str_starts_with($ruta, '/buscar');
if (!$indexable) {
    header('X-Robots-Tag: noindex, nofollow');
}
if (str_starts_with($ruta, '/admin')) {
    header('Cache-Control: no-store, private');
}

function redirigir(string $destino): never
{
    header('Location: ' . $destino, true, 303);
    exit;
}

function soloTexto(?string $valor, int $max = 500): string
{
    return mb_substr(trim((string) $valor), 0, $max);
}

function noEncontrado(): never
{
    http_response_code(404);
    Vista::render('404', ['titulo' => 'No encontrado · TallerAbierto']);
    exit;
}

function adminAutenticado(): bool
{
    Sesion::iniciar();
    return !empty($_SESSION['admin']);
}

function requerirAdmin(): void
{
    if (!adminAutenticado()) {
        redirigir('/admin/entrar');
    }
}

function verificarCsrfAdmin(): void
{
    if (!Sesion::validarCsrf($_POST['csrf'] ?? null)) {
        Sesion::flash('error', 'La sesión expiró. Intenta de nuevo.');
        redirigir('/admin');
    }
}

try {
    if ($ruta === '/salud') {
        $dbOk = true;
        $detalle = 'ok';
        try {
            Db::uno('SELECT 1 AS ok');
        } catch (Throwable $e) {
            $dbOk = false;
            $detalle = 'sin conexión';
        }
        Vista::json([
            'ok' => $dbOk,
            'app' => 'tallerabierto-portal',
            'version' => '0.1.0',
            'php' => PHP_VERSION,
            'db' => $detalle,
            'hora' => date(DATE_ATOM),
        ], $dbOk ? 200 : 503);
        exit;
    }

    if ($ruta === '/robots.txt') {
        header('Content-Type: text/plain; charset=utf-8');
        if (seo_indexable()) {
            echo "User-agent: *\nAllow: /\nDisallow: /admin\nDisallow: /buscar\n\nSitemap: https://tallerabierto.mx/sitemap.xml\n";
        } else {
            echo "User-agent: *\nDisallow: /\n";
        }
        exit;
    }

    if ($ruta === '/sitemap.xml') {
        header('Content-Type: application/xml; charset=utf-8');
        $base = 'https://tallerabierto.mx';
        $urls = [['loc' => $base . '/', 'lastmod' => date('Y-m-d')]];
        foreach ($repo->oficiosSitemap() as $slug) {
            $urls[] = ['loc' => $base . '/oficios/' . $slug, 'lastmod' => date('Y-m-d')];
        }
        foreach ($repo->talleresSitemap() as $t) {
            $urls[] = ['loc' => $base . '/taller/' . $t['slug'], 'lastmod' => substr((string) $t['creado_en'], 0, 10) ?: date('Y-m-d')];
        }
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($urls as $u) {
            echo '  <url><loc>' . htmlspecialchars($u['loc'], ENT_XML1) . '</loc><lastmod>' . htmlspecialchars($u['lastmod'], ENT_XML1) . '</lastmod></url>' . "\n";
        }
        echo '</urlset>';
        exit;
    }

    if ($ruta === '/' && $metodo === 'GET') {
        $total = $repo->contarTalleresPublicados();
        Vista::render('home', [
            'titulo' => 'TallerAbierto · el directorio de los oficios de México',
            'descripcion' => 'Encuentra herreros, carpinteros, electricistas y panaderos con identidad revisada, precio desde y trabajos con foto. Directorio de oficios de México.',
            'oficios' => $repo->oficios(),
            'destacados' => $repo->destacados(6),
            'colonias' => $repo->colonias(),
            'total' => $total,
            'jsonLd' => [
                [
                    '@type' => 'WebSite',
                    '@id' => 'https://tallerabierto.mx/#website',
                    'url' => 'https://tallerabierto.mx/',
                    'name' => 'TallerAbierto',
                    'description' => 'Directorio de oficios y servicios manuales de México',
                    'inLanguage' => 'es-MX',
                    'publisher' => ['@id' => 'https://tallerabierto.mx/#organizacion'],
                    'potentialAction' => [
                        '@type' => 'SearchAction',
                        'target' => ['@type' => 'EntryPoint', 'urlTemplate' => 'https://tallerabierto.mx/buscar?q={search_term_string}'],
                        'query-input' => 'required name=search_term_string',
                    ],
                ],
                [
                    '@type' => 'Organization',
                    '@id' => 'https://tallerabierto.mx/#organizacion',
                    'name' => 'TallerAbierto',
                    'url' => 'https://tallerabierto.mx/',
                    'description' => 'Directorio y comunidad de oficios de México',
                    'areaServed' => ['@type' => 'Country', 'name' => 'México'],
                ],
            ],
        ]);
        exit;
    }

    if ($ruta === '/buscar' && $metodo === 'GET') {
        $q = soloTexto($_GET['q'] ?? '', 80);
        $oficio = soloTexto($_GET['oficio'] ?? '', 60);
        $colonia = soloTexto($_GET['colonia'] ?? '', 80);
        $verificados = isset($_GET['verificados']);
        if ($q === '' && $colonia === '' && !$verificados && $oficio !== '') {
            header('Location: /oficios/' . urlencode($oficio), true, 301);
            exit;
        }
        $resultados = $repo->buscar($q, $oficio, $colonia, $verificados);
        Vista::render('buscar', [
            'titulo' => 'Buscar talleres · TallerAbierto',
            'descripcion' => 'Busca talleres verificados por oficio y colonia en Guadalajara.',
            'oficios' => $repo->oficios(),
            'resultados' => $resultados,
            'q' => $q,
            'oficio' => $oficio,
            'colonia' => $colonia,
            'verificados' => $verificados,
        ]);
        exit;
    }

    if (preg_match('#^/oficios/([a-z0-9-]+)$#', $ruta, $m) === 1 && $metodo === 'GET') {
        $oficioActual = $repo->oficioPorSlug($m[1]);
        if ($oficioActual === null) {
            noEncontrado();
        }
        $talleresOficio = $repo->talleresPorOficio($oficioActual['slug']);
        $base = 'https://tallerabierto.mx';
        $lista = [];
        foreach ($talleresOficio as $i => $t) {
            $lista[] = ['@type' => 'ListItem', 'position' => $i + 1, 'url' => $base . '/taller/' . $t['slug'], 'name' => $t['nombre']];
        }
        Vista::render('oficio', [
            'titulo' => $oficioActual['nombre'] . ' en Guadalajara · TallerAbierto',
            'descripcion' => mb_substr((string) $oficioActual['descripcion'], 0, 150) . ' Talleres con precio desde y contacto directo en Guadalajara.',
            'oficio' => $oficioActual,
            'talleres' => $talleresOficio,
            'oficios' => $repo->oficios(),
            'jsonLd' => [
                [
                    '@type' => 'CollectionPage',
                    'name' => $oficioActual['nombre'] . ' en Guadalajara',
                    'description' => $oficioActual['descripcion'],
                    'url' => $base . '/oficios/' . $oficioActual['slug'],
                    'isPartOf' => ['@id' => $base . '/#website'],
                ],
                ['@type' => 'ItemList', 'name' => 'Talleres de ' . $oficioActual['nombre'], 'itemListElement' => $lista],
                ['@type' => 'BreadcrumbList', 'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Inicio', 'item' => $base . '/'],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => $oficioActual['nombre'], 'item' => $base . '/oficios/' . $oficioActual['slug']],
                ]],
            ],
        ]);
        exit;
    }

    if (preg_match('#^/taller/([a-z0-9-]+)$#', $ruta, $m) === 1 && $metodo === 'GET') {
        $taller = $repo->porSlug($m[1]);
        if ($taller === null) {
            noEncontrado();
        }
        if ($taller['es_demo']) {
            header('X-Robots-Tag: noindex, nofollow');
        }
        $base = 'https://tallerabierto.mx';
        $urlTaller = $base . '/taller/' . $taller['slug'];
        $tipos = [
            'electricidad' => 'Electrician',
            'panaderia' => 'Bakery',
            'mecanica' => 'AutoRepair',
            'plomeria' => 'Plumber',
            'albanileria' => 'GeneralContractor',
        ];
        $tipo = $tipos[$taller['oficio_slug']] ?? 'LocalBusiness';
        $negocio = [
            '@type' => $tipo,
            '@id' => $urlTaller . '#taller',
            'name' => $taller['nombre'],
            'description' => $taller['descripcion'],
            'url' => $urlTaller,
            'address' => [
                '@type' => 'PostalAddress',
                'streetAddress' => $taller['colonia'],
                'addressLocality' => $taller['municipio'],
                'addressRegion' => $taller['estado_geo'],
                'addressCountry' => 'MX',
            ],
            'areaServed' => ['@type' => 'City', 'name' => $taller['municipio']],
        ];
        if (!$taller['es_demo'] && !empty($taller['whatsapp'])) {
            $negocio['telephone'] = '+52' . preg_replace('/\D+/', '', (string) $taller['whatsapp']);
        }
        if (!$taller['es_demo'] && (int) $taller['resenas_count'] > 0) {
            $negocio['aggregateRating'] = [
                '@type' => 'AggregateRating',
                'ratingValue' => (float) $taller['rating'],
                'reviewCount' => (int) $taller['resenas_count'],
            ];
        }
        if (!empty($taller['precio_desde_centavos'])) {
            $negocio['priceRange'] = 'Desde $' . number_format(((int) $taller['precio_desde_centavos']) / 100, 0, '.', ',') . ' MXN';
        }
        Vista::render('taller', [
            'titulo' => $taller['nombre'] . ' · TallerAbierto',
            'descripcion' => mb_substr((string) $taller['descripcion'], 0, 155),
            'taller' => $taller,
            'servicios' => $repo->servicios((int) $taller['id']),
            'resenas' => $repo->resenas((int) $taller['id']),
            'noindex' => (bool) $taller['es_demo'],
            'jsonLd' => [
                $negocio,
                ['@type' => 'BreadcrumbList', 'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Inicio', 'item' => $base . '/'],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => $taller['oficio'], 'item' => $base . '/oficios/' . $taller['oficio_slug']],
                    ['@type' => 'ListItem', 'position' => 3, 'name' => $taller['nombre'], 'item' => $urlTaller],
                ]],
            ],
        ]);
        exit;
    }

    if (preg_match('#^/taller/([a-z0-9-]+)/contacto$#', $ruta, $m) === 1 && $metodo === 'POST') {
        $taller = $repo->porSlug($m[1]);
        if ($taller === null) {
            noEncontrado();
        }
        if (!Sesion::validarCsrf($_POST['csrf'] ?? null)) {
            Sesion::flash('error', 'La sesión expiró. Intenta de nuevo.');
            redirigir('/taller/' . $taller['slug']);
        }
        if (!Sesion::permitirEnvio('contacto', 3, 600)) {
            Sesion::flash('error', 'Demasiadas solicitudes seguidas. Espera unos minutos.');
            redirigir('/taller/' . $taller['slug']);
        }
        $nombre = soloTexto($_POST['nombre'] ?? '', 120);
        $telefono = preg_replace('/\D+/', '', (string) ($_POST['telefono'] ?? ''));
        $mensaje = soloTexto($_POST['mensaje'] ?? '', 2000);
        $honeypot = soloTexto($_POST['sitio_web'] ?? '', 10);
        if ($honeypot !== '' || mb_strlen($nombre) < 3 || strlen((string) $telefono) < 10) {
            Sesion::flash('error', 'Revisa tu nombre y teléfono (10 dígitos).');
            redirigir('/taller/' . $taller['slug']);
        }
        $repo->registrarContacto((int) $taller['id'], $nombre, (string) $telefono, $mensaje, 'ficha');
        Correo::avisarContacto($taller, ['nombre' => $nombre, 'telefono' => (string) $telefono, 'mensaje' => $mensaje]);
        Sesion::flash('exito', 'Listo. ' . $taller['nombre'] . ' recibirá tu solicitud y te contactará por teléfono.');
        redirigir('/gracias');
    }

    if ($ruta === '/publicar' && $metodo === 'GET') {
        Vista::render('publicar', [
            'titulo' => 'Publica tu taller · TallerAbierto',
            'descripcion' => 'Publica tu taller gratis en TallerAbierto. Te verificamos a mano y te damos herramientas para cotizar y cobrar mejor.',
            'oficios' => $repo->oficios(),
            'datos' => [],
            'errores' => [],
        ]);
        exit;
    }

    if ($ruta === '/publicar' && $metodo === 'POST') {
        $oficios = $repo->oficios();
        $datos = [
            'nombre' => soloTexto($_POST['nombre'] ?? '', 160),
            'oficio_id' => (int) ($_POST['oficio_id'] ?? 0),
            'descripcion' => soloTexto($_POST['descripcion'] ?? '', 1200),
            'colonia' => soloTexto($_POST['colonia'] ?? '', 120),
            'municipio' => soloTexto($_POST['municipio'] ?? 'Guadalajara', 120),
            'whatsapp' => preg_replace('/\D+/', '', (string) ($_POST['whatsapp'] ?? '')),
            'correo' => filter_var($_POST['correo'] ?? '', FILTER_VALIDATE_EMAIL) ?: '',
        ];
        $errores = [];
        if (!Sesion::validarCsrf($_POST['csrf'] ?? null)) {
            $errores[] = 'La sesión expiró. Intenta de nuevo.';
        }
        if (!Sesion::permitirEnvio('publicar', 5, 900)) {
            $errores[] = 'Demasiados envíos seguidos. Espera unos minutos.';
        }
        if (mb_strlen($datos['nombre']) < 3) {
            $errores[] = 'Escribe el nombre del taller.';
        }
        $oficioValido = false;
        foreach ($oficios as $oficio) {
            if ((int) $oficio['id'] === $datos['oficio_id']) {
                $oficioValido = true;
                break;
            }
        }
        if (!$oficioValido) {
            $errores[] = 'Elige un oficio.';
        }
        if ($datos['colonia'] === '') {
            $errores[] = 'Escribe tu colonia.';
        }
        if (strlen((string) $datos['whatsapp']) < 10) {
            $errores[] = 'Escribe un WhatsApp de 10 dígitos.';
        }
        if ($datos['descripcion'] !== '' && mb_strlen($datos['descripcion']) < 20) {
            $errores[] = 'Cuéntanos un poco más de lo que haces (mínimo 20 caracteres).';
        }
        if (soloTexto($_POST['sitio_web'] ?? '', 10) !== '') {
            $errores[] = 'No pudimos validar el formulario.';
        }
        if ($errores !== []) {
            Vista::render('publicar', [
                'titulo' => 'Publica tu taller · TallerAbierto',
                'descripcion' => 'Publica tu taller gratis en TallerAbierto.',
                'oficios' => $oficios,
                'datos' => $datos,
                'errores' => $errores,
            ]);
            exit;
        }
        $datos['slug'] = Texto::slug($datos['nombre']);
        $creado = $repo->crearTaller($datos);
        $tallerNuevo = $repo->porSlug($creado['slug']);
        if ($tallerNuevo !== null) {
            Correo::avisarAlta($tallerNuevo);
        }
        Sesion::flash('exito', 'Recibimos tu taller. Lo revisamos a mano y te contactamos por WhatsApp para verificarlo.');
        redirigir('/gracias');
    }

    if ($ruta === '/gracias') {
        Vista::render('gracias', [
            'titulo' => 'Gracias · TallerAbierto',
            'descripcion' => 'Recibimos tu solicitud.',
        ]);
        exit;
    }


    // ---------- Administración ----------
    if ($ruta === '/admin/entrar' && $metodo === 'GET') {
        if (adminAutenticado()) {
            redirigir('/admin');
        }
        Vista::render('admin/login', [
            'titulo' => 'Entrar al panel · TallerAbierto',
            'descripcion' => 'Acceso al panel de administración.',
        ]);
        exit;
    }

    if ($ruta === '/admin/entrar' && $metodo === 'POST') {
        if (!Sesion::validarCsrf($_POST['csrf'] ?? null)) {
            Sesion::flash('error', 'La sesión expiró. Intenta de nuevo.');
            redirigir('/admin/entrar');
        }
        if (!Sesion::permitirEnvio('admin-login', 5, 600)) {
            Sesion::flash('error', 'Demasiados intentos. Espera unos minutos.');
            redirigir('/admin/entrar');
        }
        $hash = Env::get('ADMIN_PASSWORD_HASH');
        $password = (string) ($_POST['password'] ?? '');
        if (!$hash || !password_verify($password, $hash)) {
            Sesion::flash('error', 'Contraseña incorrecta.');
            redirigir('/admin/entrar');
        }
        session_regenerate_id(true);
        $_SESSION['admin'] = true;
        redirigir('/admin');
    }

    if ($ruta === '/admin' && $metodo === 'GET') {
        requerirAdmin();
        Vista::render('admin/home', [
            'layout' => 'admin/layout',
            'titulo' => 'Panel · TallerAbierto',
            'descripcion' => 'Panel de administración del directorio.',
            'stats' => $repo->stats(),
            'pendientes' => $repo->talleresAdmin('pendiente'),
            'contactos' => $repo->contactosAdmin(10),
        ]);
        exit;
    }

    if ($ruta === '/admin/talleres' && $metodo === 'GET') {
        requerirAdmin();
        $estado = soloTexto($_GET['estado'] ?? 'todos', 20);
        Vista::render('admin/talleres', [
            'layout' => 'admin/layout',
            'titulo' => 'Talleres · Panel TallerAbierto',
            'descripcion' => 'Revisión y publicación de talleres.',
            'talleres' => $repo->talleresAdmin($estado),
            'estado' => $estado,
        ]);
        exit;
    }

    if (preg_match('#^/admin/talleres/(\d+)/estado$#', $ruta, $m) === 1 && $metodo === 'POST') {
        requerirAdmin();
        verificarCsrfAdmin();
        $estado = soloTexto($_POST['estado'] ?? '', 20);
        if (in_array($estado, ['publicado', 'pendiente', 'pausado', 'rechazado'], true)) {
            $repo->cambiarEstado((int) $m[1], $estado);
            Sesion::flash('exito', 'Taller actualizado a “' . $estado . '”.');
        }
        redirigir('/admin/talleres');
    }

    if (preg_match('#^/admin/talleres/(\d+)/verificado$#', $ruta, $m) === 1 && $metodo === 'POST') {
        requerirAdmin();
        verificarCsrfAdmin();
        $repo->alternarVerificado((int) $m[1]);
        Sesion::flash('exito', 'Sello de verificación actualizado.');
        redirigir('/admin/talleres');
    }

    if ($ruta === '/admin/contactos' && $metodo === 'GET') {
        requerirAdmin();
        Vista::render('admin/contactos', [
            'layout' => 'admin/layout',
            'titulo' => 'Solicitudes · Panel TallerAbierto',
            'descripcion' => 'Solicitudes de contacto del directorio.',
            'contactos' => $repo->contactosAdmin(200),
        ]);
        exit;
    }

    if ($ruta === '/admin/salir' && $metodo === 'POST') {
        verificarCsrfAdmin();
        unset($_SESSION['admin']);
        session_regenerate_id(true);
        redirigir('/admin/entrar');
    }

    noEncontrado();
} catch (Throwable $e) {
    error_log('[tallerabierto] ' . $e->getMessage());
    http_response_code(500);
    Vista::render('404', [
        'titulo' => 'Algo se atoró · TallerAbierto',
        'mensaje' => 'Algo se atoró de nuestro lado. Intenta otra vez en un momento.',
    ]);
}
