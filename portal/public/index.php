<?php
declare(strict_types=1);

use TallerAbierto\Core\Correo;
use TallerAbierto\Core\Db;
use TallerAbierto\Core\Env;
use TallerAbierto\Core\Foto;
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
$indexable = seo_indexable() && !str_starts_with($ruta, '/admin') && !str_starts_with($ruta, '/panel') && !str_starts_with($ruta, '/buscar');
if (!$indexable) {
    header('X-Robots-Tag: noindex, nofollow');
}
if (str_starts_with($ruta, '/admin') || str_starts_with($ruta, '/panel')) {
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

function maestroActual(): ?array
{
    Sesion::iniciar();
    if (empty($_SESSION['maestro_id'])) {
        return null;
    }
    global $repo;
    return $repo->porId((int) $_SESSION['maestro_id']);
}

function requerirMaestro(): array
{
    $taller = maestroActual();
    if ($taller === null) {
        redirigir('/panel/entrar');
    }
    return $taller;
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
            echo "User-agent: *\nAllow: /\nDisallow: /admin\nDisallow: /panel\nDisallow: /buscar\n\nSitemap: https://tallerabierto.mx/sitemap.xml\n";
        } else {
            echo "User-agent: *\nDisallow: /\n";
        }
        exit;
    }

    if ($ruta === '/sitemap.xml') {
        header('Content-Type: application/xml; charset=utf-8');
        $base = 'https://tallerabierto.mx';
        $urls = [['loc' => $base . '/', 'lastmod' => date('Y-m-d')]];
        foreach (['/oficios', '/publicar', '/como-funciona', '/confianza', '/sobre', '/contacto', '/apoya', '/terminos', '/aviso-de-privacidad', '/creditos'] as $fija) {
            $urls[] = ['loc' => $base . $fija, 'lastmod' => date('Y-m-d')];
        }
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
            'titulo' => 'TallerAbierto · El oficio que buscas, en tu colonia',
            'descripcion' => 'Directorio de oficios de México: maestros con identidad revisada, reseñas de trabajos reales y contacto directo. Publica tu perfil gratis.',
            'oficios' => $repo->oficios(),
            'destacados' => $repo->destacados(6),
            'colonias' => $repo->colonias(),
            'total' => $total,
            'mapa' => true,
            'mapaTalleres' => $repo->mapaTalleres(),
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
        $pagina = max(1, (int) ($_GET['pagina'] ?? 1));
        $porPagina = 12;
        $totalResultados = $repo->contarBusqueda($q, $oficio, $colonia, $verificados);
        $paginas = max(1, (int) ceil($totalResultados / $porPagina));
        $pagina = min($pagina, $paginas);
        $resultados = $repo->buscar($q, $oficio, $colonia, $verificados, $porPagina, ($pagina - 1) * $porPagina);
        Vista::render('buscar', [
            'titulo' => 'Buscar talleres · TallerAbierto',
            'descripcion' => 'Busca maestros verificados por oficio y colonia en todo México.',
            'oficios' => $repo->oficios(),
            'resultados' => $resultados,
            'total' => $totalResultados,
            'pagina' => $pagina,
            'paginas' => $paginas,
            'q' => $q,
            'oficio' => $oficio,
            'colonia' => $colonia,
            'verificados' => $verificados,
        ]);
        exit;
    }

    if ($ruta === '/oficios' && $metodo === 'GET') {
        $q = soloTexto($_GET['q'] ?? '', 80);
        $oficios = $repo->oficios();
        if ($q !== '') {
            $oficios = array_values(array_filter($oficios, function (array $oficio) use ($q): bool {
                return mb_stripos((string) $oficio['nombre'], $q) !== false
                    || mb_stripos((string) $oficio['descripcion'], $q) !== false;
            }));
        }
        Vista::render('oficios', [
            'titulo' => 'Todos los oficios · TallerAbierto',
            'descripcion' => 'Catálogo de oficios de México: técnicos, servicios, campo, urbanos y artesanales. Si el tuyo no está, puedes crearlo.',
            'oficios' => $oficios,
            'categorias' => categorias_oficio(),
            'q' => $q,
        ]);
        exit;
    }

    if (preg_match('#^/oficios/([a-z0-9-]+)$#', $ruta, $m) === 1 && $metodo === 'GET') {
        $oficioActual = $repo->oficioPorSlug($m[1]);
        if ($oficioActual === null) {
            noEncontrado();
        }
        $talleresOficio = $repo->talleresPorOficio($oficioActual['slug']);
        $sinTalleres = (int) $oficioActual['talleres'] === 0;
        if ($sinTalleres) {
            header('X-Robots-Tag: noindex, nofollow');
        }
        $base = 'https://tallerabierto.mx';
        $lista = [];
        foreach ($talleresOficio as $i => $t) {
            $lista[] = ['@type' => 'ListItem', 'position' => $i + 1, 'url' => $base . '/taller/' . $t['slug'], 'name' => $t['nombre']];
        }
        Vista::render('oficio', [
            'titulo' => $oficioActual['nombre'] . ' en México · TallerAbierto',
            'descripcion' => mb_substr((string) $oficioActual['descripcion'], 0, 150) . ' Maestros con precio desde y contacto directo en México.',
            'oficio' => $oficioActual,
            'talleres' => $talleresOficio,
            'noindex' => $sinTalleres,
            'oficios' => $repo->oficios(),
            'jsonLd' => [
                [
                    '@type' => 'CollectionPage',
                    'name' => $oficioActual['nombre'] . ' en México',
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
        $repo->incrementarVista((int) $taller['id']);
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
            'titulo' => 'Publica tu perfil · TallerAbierto',
            'descripcion' => 'Publica tu perfil de oficio gratis en TallerAbierto. Te verificamos a mano y te damos panel para atender solicitudes y reseñas.',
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
            'responsable' => soloTexto($_POST['responsable'] ?? '', 120),
            'oficio_id' => is_numeric($_POST['oficio_id'] ?? null) ? (int) $_POST['oficio_id'] : 0,
            'oficio_nuevo' => soloTexto($_POST['oficio_nuevo'] ?? '', 80),
            'categoria_nueva' => soloTexto($_POST['categoria_nueva'] ?? 'tecnico', 30),
            'descripcion' => soloTexto($_POST['descripcion'] ?? '', 1200),
            'colonia' => soloTexto($_POST['colonia'] ?? '', 120),
            'municipio' => soloTexto($_POST['municipio'] ?? '', 120),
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
        if (mb_strlen($datos['responsable']) < 3) {
            $errores[] = 'Escribe tu nombre (la persona que responde).';
        }
        $esOficioNuevo = ($_POST['oficio_id'] ?? '') === 'nuevo'
            || ($datos['oficio_id'] === 0 && $datos['oficio_nuevo'] !== '');
        $oficioValido = false;
        foreach ($oficios as $oficio) {
            if ((int) $oficio['id'] === $datos['oficio_id']) {
                $oficioValido = true;
                break;
            }
        }
        if ($esOficioNuevo) {
            if (mb_strlen($datos['oficio_nuevo']) < 3) {
                $errores[] = 'Escribe el nombre de tu oficio.';
            }
            if (!array_key_exists($datos['categoria_nueva'], categorias_oficio())) {
                $errores[] = 'Elige una familia para tu oficio.';
            }
        } elseif (!$oficioValido) {
            $errores[] = 'Elige un oficio o escribe el tuyo.';
        }
        if ($datos['colonia'] === '') {
            $errores[] = 'Escribe tu colonia.';
        }
        if ($datos['municipio'] === '') {
            $errores[] = 'Escribe tu ciudad o municipio.';
        }
        if (strlen((string) $datos['whatsapp']) < 10) {
            $errores[] = 'Escribe un WhatsApp de 10 dígitos.';
        }
        if ($datos['correo'] === '') {
            $errores[] = 'Escribe un correo válido: ahí enviaremos el enlace para activar tu perfil.';
        } elseif ($repo->perfilReciente((string) $datos['whatsapp'], $datos['correo'])) {
            $errores[] = 'Ya recibimos un perfil con este WhatsApp o correo en las últimas 24 horas. Revisa tu correo o escríbenos.';
        }
        if ($datos['descripcion'] !== '' && mb_strlen($datos['descripcion']) < 20) {
            $errores[] = 'Cuéntanos un poco más de lo que haces (mínimo 20 caracteres).';
        }
        if (soloTexto($_POST['sitio_web'] ?? '', 10) !== '') {
            $errores[] = 'No pudimos validar el formulario.';
        }
        $fotoError = isset($_FILES['foto']) ? Foto::validar($_FILES['foto'], 200) : null;
        if ($fotoError !== null) {
            $errores[] = $fotoError;
        }
        $logoError = isset($_FILES['logo']) ? Foto::validar($_FILES['logo'], 64) : null;
        if ($logoError !== null) {
            $errores[] = 'Logo: ' . $logoError;
        }
        if ($errores !== []) {
            Vista::render('publicar', [
                'titulo' => 'Publica tu perfil · TallerAbierto',
                'descripcion' => 'Publica tu taller gratis en TallerAbierto.',
                'oficios' => $oficios,
                'datos' => $datos,
                'errores' => $errores,
            ]);
            exit;
        }
        if ($esOficioNuevo) {
            $oficioCreado = $repo->crearOficio($datos['oficio_nuevo'], $datos['categoria_nueva'], 'Oficio propuesto por la comunidad: ' . $datos['oficio_nuevo']);
            $datos['oficio_id'] = $oficioCreado['id'];
        }
        $datos['slug'] = Texto::slug($datos['nombre']);
        $creado = $repo->crearTaller($datos);
        $tallerNuevo = $repo->porSlug($creado['slug']);
        $correoEnviado = false;
        if ($tallerNuevo !== null) {
            $foto = Foto::guardarPortada($_FILES['foto'] ?? [], 'uploads/talleres', (string) $tallerNuevo['id']);
            if ($foto['ok'] && $foto['ruta'] !== null) {
                $repo->actualizarFoto((int) $tallerNuevo['id'], $foto['ruta']);
                $tallerNuevo['foto'] = $foto['ruta'];
            } elseif ($foto['error'] !== null) {
                Sesion::flash('error', 'La foto no se pudo guardar: ' . $foto['error'] . ' Puedes intentarlo de nuevo desde tu panel.');
            }
            $logo = Foto::guardarLogo($_FILES['logo'] ?? [], 'uploads/logos', (string) $tallerNuevo['id']);
            if ($logo['ok'] && $logo['ruta'] !== null) {
                $repo->actualizarLogo((int) $tallerNuevo['id'], $logo['ruta']);
                $tallerNuevo['logo'] = $logo['ruta'];
            } elseif ($logo['error'] !== null) {
                Sesion::flash('error', 'El logo no se pudo guardar: ' . $logo['error'] . ' Puedes intentarlo de nuevo desde tu panel.');
            }
            $token = $repo->crearTokenVerificacion((int) $tallerNuevo['id']);
            $enlace = canonical_url('/verificar/' . $token);
            $correoEnviado = Correo::verificarCorreo($tallerNuevo, $enlace);
            Correo::avisarAlta($tallerNuevo);
        }
        if ($correoEnviado) {
            Sesion::flash('exito', 'Revisa tu correo: te enviamos el enlace para activar tu perfil' . ($esOficioNuevo ? ' y tu oficio' : '') . '.');
        } else {
            Sesion::flash('error', 'Recibimos tu perfil, pero no pudimos enviar el correo de activación. Escríbenos a informes@tallerabierto.mx.');
        }
        redirigir('/gracias?verifica=1');
    }

    if ($ruta === '/gracias') {
        Vista::render('gracias', [
            'titulo' => 'Gracias · TallerAbierto',
            'descripcion' => 'Recibimos tu solicitud.',
            'verifica' => isset($_GET['verifica']),
        ]);
        exit;
    }


    if (preg_match('#^/verificar/([a-f0-9]{64})$#', $ruta, $m) === 1 && $metodo === 'GET') {
        $tallerVerificado = $repo->verificarCorreo($m[1]);
        if ($tallerVerificado === null) {
            Vista::render('verificar', [
                'titulo' => 'Enlace vencido · TallerAbierto',
                'descripcion' => 'El enlace de verificación venció o ya se usó.',
                'error' => 'Este enlace venció o ya se usó. Puedes pedir uno nuevo desde tu panel o escribirnos.',
            ]);
            exit;
        }
        session_regenerate_id(true);
        $_SESSION['maestro_id'] = (int) $tallerVerificado['id'];
        Sesion::flash('exito', $tallerVerificado['estado'] === 'publicado'
            ? 'Correo confirmado. Tu perfil ya está publicado.'
            : 'Correo confirmado. Revisaremos tu perfil para publicarlo.');
        redirigir('/panel');
    }

    // ---------- Páginas de confianza ----------
    $paginas = [
        '/como-funciona' => ['como-funciona', 'Cómo funciona · TallerAbierto', 'Busca, compara y contacta directo al maestro. Sin comisiones para quien busca.'],
        '/confianza' => ['confianza', 'Confianza y verificación · TallerAbierto', 'Qué revisamos, qué no y cómo verificamos identidad, domicilio y referencias.'],
        '/sobre' => ['sobre', 'Sobre TallerAbierto', 'Un directorio para la gente que hace las cosas. Cobertura nacional desde Guadalajara.'],
        '/contacto' => ['contacto', 'Contacto · TallerAbierto', 'Escríbenos para dudas, reportes de perfiles o alianzas.'],
        '/aviso-de-privacidad' => ['aviso-de-privacidad', 'Aviso de privacidad · TallerAbierto', 'Qué datos recabamos y cómo ejercer tus derechos ARCO.'],
        '/terminos' => ['terminos', 'Términos de uso · TallerAbierto', 'Reglas del directorio, verificación y límites de responsabilidad.'],
        '/creditos' => ['creditos', 'Créditos de fotos y mapas · TallerAbierto', 'Licencias de las fotos de oficios y datos de OpenStreetMap.'],
        '/apoya' => ['apoya', 'Apoya la campaña · TallerAbierto', 'Ayúdanos a mantener el directorio de oficios y verificar a los primeros maestros.'],
    ];
    if (isset($paginas[$ruta]) && $metodo === 'GET') {
        [$plantilla, $titulo, $descripcion] = $paginas[$ruta];
        Vista::render($plantilla, [
            'titulo' => $titulo,
            'descripcion' => $descripcion,
            'oficios' => $repo->oficios(),
        ]);
        exit;
    }

    // ---------- Panel del maestro ----------
    if ($ruta === '/panel/entrar' && $metodo === 'GET') {
        $token = trim((string) ($_GET['token'] ?? ''));
        if ($token !== '') {
            $taller = $repo->consumirAcceso($token);
            if ($taller === null) {
                Sesion::flash('error', 'El enlace venció o ya se usó. Pide uno nuevo.');
                redirigir('/panel/entrar');
            }
            session_regenerate_id(true);
            $_SESSION['maestro_id'] = (int) $taller['id'];
            Sesion::flash('exito', 'Bienvenido, ' . ($taller['responsable'] ?: $taller['nombre']) . '.');
            redirigir('/panel');
        }
        if (maestroActual() !== null) {
            redirigir('/panel');
        }
        Vista::render('panel/login', [
            'titulo' => 'Entrar a mi panel · TallerAbierto',
            'descripcion' => 'Acceso para maestros de oficio.',
        ]);
        exit;
    }

    if ($ruta === '/panel/entrar' && $metodo === 'POST') {
        if (!Sesion::validarCsrf($_POST['csrf'] ?? null)) {
            Sesion::flash('error', 'La sesión expiró. Intenta de nuevo.');
            redirigir('/panel/entrar');
        }
        if (!Sesion::permitirEnvio('panel-login', 4, 600)) {
            Sesion::flash('error', 'Demasiados intentos. Espera unos minutos.');
            redirigir('/panel/entrar');
        }
        $correo = mb_strtolower(trim((string) ($_POST['correo'] ?? '')));
        if (filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            $taller = $repo->porCorreo($correo);
            if ($taller !== null) {
                $token = $repo->crearAcceso($correo);
                $enlace = canonical_url('/panel/entrar') . '?token=' . urlencode($token);
                Correo::enviarAcceso($correo, $enlace);
            }
        }
        Sesion::flash('exito', 'Si el correo está registrado, te enviamos un enlace para entrar. Revisa también spam.');
        redirigir('/panel/entrar');
    }

    if ($ruta === '/panel/salir') {
        unset($_SESSION['maestro_id']);
        session_regenerate_id(true);
        Sesion::flash('exito', 'Saliste de tu panel.');
        redirigir('/panel/entrar');
    }

    if ($ruta === '/panel') {
        $taller = requerirMaestro();
        Vista::render('panel/home', [
            'titulo' => 'Mi panel · TallerAbierto',
            'descripcion' => 'Solicitudes, reseñas y perfil.',
            'layout' => 'panel/layout',
            'taller' => $taller,
            'resumen' => $repo->resumenPanel((int) $taller['id']),
            'contactos' => array_slice($repo->contactosTaller((int) $taller['id']), 0, 8),
            'resenas' => array_slice($repo->resenasTaller((int) $taller['id']), 0, 5),
        ]);
        exit;
    }

    if ($ruta === '/panel/solicitudes') {
        $taller = requerirMaestro();
        if ($metodo === 'POST') {
            if (!Sesion::validarCsrf($_POST['csrf'] ?? null)) {
                Sesion::flash('error', 'La sesión expiró. Intenta de nuevo.');
                redirigir('/panel/solicitudes');
            }
            $repo->cambiarEstadoContacto((int) ($_POST['contacto_id'] ?? 0), (int) $taller['id'], (string) ($_POST['estado'] ?? ''));
            Sesion::flash('exito', 'Solicitud actualizada.');
            redirigir('/panel/solicitudes');
        }
        Vista::render('panel/solicitudes', [
            'titulo' => 'Solicitudes · TallerAbierto',
            'descripcion' => 'Solicitudes de contacto.',
            'layout' => 'panel/layout',
            'taller' => $taller,
            'contactos' => $repo->contactosTaller((int) $taller['id']),
        ]);
        exit;
    }

    if ($ruta === '/panel/resenas') {
        $taller = requerirMaestro();
        if ($metodo === 'POST') {
            if (!Sesion::validarCsrf($_POST['csrf'] ?? null)) {
                Sesion::flash('error', 'La sesión expiró. Intenta de nuevo.');
                redirigir('/panel/resenas');
            }
            $repo->responderResena((int) ($_POST['resena_id'] ?? 0), (int) $taller['id'], soloTexto($_POST['respuesta'] ?? '', 1200));
            Sesion::flash('exito', 'Respuesta guardada.');
            redirigir('/panel/resenas');
        }
        Vista::render('panel/resenas', [
            'titulo' => 'Reseñas · TallerAbierto',
            'descripcion' => 'Reseñas de clientes.',
            'layout' => 'panel/layout',
            'taller' => $taller,
            'resenas' => $repo->resenasTaller((int) $taller['id']),
        ]);
        exit;
    }

    if ($ruta === '/panel/reenviar-verificacion' && $metodo === 'POST') {
        $taller = requerirMaestro();
        if (!Sesion::validarCsrf($_POST['csrf'] ?? null)) {
            Sesion::flash('error', 'La sesión expiró. Intenta de nuevo.');
            redirigir('/panel');
        }
        $token = $repo->reenviarVerificacion((int) $taller['id']);
        if ($token !== null) {
            Correo::verificarCorreo($taller, canonical_url('/verificar/' . $token));
            Sesion::flash('exito', 'Te reenviamos el enlace de activación a ' . $taller['correo'] . '.');
        } else {
            Sesion::flash('error', 'No hay correo registrado. Escríbenos a informes@tallerabierto.mx.');
        }
        redirigir('/panel');
    }

    if ($ruta === '/panel/perfil') {
        $taller = requerirMaestro();
        $errores = [];
        if ($metodo === 'POST') {
            if (!Sesion::validarCsrf($_POST['csrf'] ?? null)) {
                $errores[] = 'La sesión expiró. Intenta de nuevo.';
            }
            $datos = [
                'responsable' => soloTexto($_POST['responsable'] ?? '', 120),
                'descripcion' => soloTexto($_POST['descripcion'] ?? '', 1200),
                'whatsapp' => preg_replace('/\D+/', '', (string) ($_POST['whatsapp'] ?? '')),
                'colonia' => soloTexto($_POST['colonia'] ?? '', 120),
                'municipio' => soloTexto($_POST['municipio'] ?? '', 120),
                'horario' => soloTexto($_POST['horario'] ?? '', 180),
                'precio' => (int) round(((float) ($_POST['precio'] ?? 0)) * 100),
            ];
            if (mb_strlen($datos['responsable']) < 3) $errores[] = 'Escribe tu nombre.';
            if (strlen((string) $datos['whatsapp']) < 10) $errores[] = 'Escribe un WhatsApp de 10 dígitos.';
            if ($datos['colonia'] === '') $errores[] = 'Escribe tu colonia.';
            $fotoError = isset($_FILES['foto']) ? Foto::validar($_FILES['foto'], 200) : null;
            if ($fotoError !== null) {
                $errores[] = $fotoError;
            }
            $logoError = isset($_FILES['logo']) ? Foto::validar($_FILES['logo'], 64) : null;
            if ($logoError !== null) {
                $errores[] = 'Logo: ' . $logoError;
            }
            if ($errores === []) {
                $foto = Foto::guardarPortada($_FILES['foto'] ?? [], 'uploads/talleres', (string) $taller['id']);
                if ($foto['error'] !== null) {
                    $errores[] = 'La foto no se pudo guardar: ' . $foto['error'];
                }
                if ($errores === []) {
                    if ($foto['ok'] && $foto['ruta'] !== null) {
                        $repo->actualizarFoto((int) $taller['id'], $foto['ruta']);
                    }
                    $logo = Foto::guardarLogo($_FILES['logo'] ?? [], 'uploads/logos', (string) $taller['id']);
                    if ($logo['error'] !== null) {
                        $errores[] = 'El logo no se pudo guardar: ' . $logo['error'];
                    } elseif ($logo['ok'] && $logo['ruta'] !== null) {
                        $repo->actualizarLogo((int) $taller['id'], $logo['ruta']);
                    }
                    $repo->actualizarPerfil((int) $taller['id'], $datos);
                    Sesion::flash('exito', 'Perfil actualizado.');
                    redirigir('/panel/perfil');
                }
            }
            $taller = array_merge($taller, $datos, ['precio_desde_centavos' => $datos['precio']]);
        }
        Vista::render('panel/perfil', [
            'titulo' => 'Mi perfil · TallerAbierto',
            'descripcion' => 'Edita tu perfil público.',
            'layout' => 'panel/layout',
            'taller' => $taller,
            'errores' => $errores,
        ]);
        exit;
    }

    // ---------- Administración ----------
    if (preg_match('#^/admin/taller/(\d+)/panel$#', $ruta, $m) === 1) {
        requerirAdmin();
        $_SESSION['maestro_id'] = (int) $m[1];
        redirigir('/panel');
    }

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

    if ($ruta === '/admin/oficios' && $metodo === 'GET') {
        requerirAdmin();
        Vista::render('admin/oficios', [
            'layout' => 'admin/layout',
            'titulo' => 'Oficios · Panel TallerAbierto',
            'descripcion' => 'Catálogo de oficios y propuestas de la comunidad.',
            'oficios' => $repo->oficiosAdmin(),
            'pendientes' => $repo->contarOficiosPendientes(),
        ]);
        exit;
    }

    if (preg_match('#^/admin/oficios/(\d+)/estado$#', $ruta, $m) === 1 && $metodo === 'POST') {
        requerirAdmin();
        verificarCsrfAdmin();
        $repo->activarOficio((int) $m[1], ($_POST['activo'] ?? '') === '1');
        Sesion::flash('exito', 'Oficio actualizado.');
        redirigir('/admin/oficios');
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
            if ($estado === 'publicado') {
                $repo->activarOficioDeTaller((int) $m[1]);
            }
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
