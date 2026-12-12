<?php
/** @var string $contenido */
/** @var string $titulo */
/** @var string $descripcion */
/** @var string $ruta */
use TallerAbierto\Core\Sesion;
$exito = Sesion::flash('exito');
$error = Sesion::flash('error');
?><!DOCTYPE html>
<html lang="es-MX">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($titulo ?? 'TallerAbierto') ?></title>
<meta name="description" content="<?= e($descripcion ?? 'Directorio de oficios y servicios manuales de México.') ?>">
<meta property="og:title" content="<?= e($titulo ?? 'TallerAbierto') ?>">
<meta property="og:description" content="<?= e($descripcion ?? '') ?>">
<meta property="og:type" content="website">
<meta property="og:site_name" content="TallerAbierto">
<?php
$esAdmin = str_starts_with((string) $ruta, '/admin');
$esBusqueda = str_starts_with((string) $ruta, '/buscar');
$robots = (seo_indexable() && !$esAdmin && !$esBusqueda && empty($noindex)) ? 'index, follow' : 'noindex, nofollow';
$canonical = canonical_url((string) $ruta);
$baseUrl = rtrim((string) \TallerAbierto\Core\Env::get('APP_URL', 'https://tallerabierto.mx'), '/');
$verificacion = \TallerAbierto\Core\Env::get('GOOGLE_SITE_VERIFICATION');
?>
<meta name="robots" content="<?= e($robots) ?>">
<link rel="canonical" href="<?= e($canonical) ?>">
<meta property="og:url" content="<?= e($canonical) ?>">
<meta property="og:image" content="<?= e($baseUrl . asset('og.png')) ?>">
<meta property="og:image:alt" content="TallerAbierto: el oficio que buscas, en tu colonia">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:locale" content="es_MX">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:image" content="<?= e($baseUrl . asset('og.png')) ?>">
<?php if ($verificacion): ?><meta name="google-site-verification" content="<?= e($verificacion) ?>"><?php endif; ?>
<?php if (!empty($jsonLd)): ?><?= json_ld($jsonLd) ?><?php endif; ?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,300..900;1,9..144,300..900&family=Archivo:wght@400;500;600;700&family=Spline+Sans+Mono:wght@400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= asset('portal.css') ?>">
<?php if (!empty($mapa)): ?>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin="" defer></script>
<?php endif; ?>
<link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'><rect width='32' height='32' fill='%232F7FD1'/><text x='16' y='23' font-size='18' text-anchor='middle' fill='%23FFFFFF' font-family='Georgia'>t</text></svg>">
</head>
<body>
<a class="saltar" href="#contenido">Saltar al contenido</a>
<header class="nav">
  <div class="wrap nav-in">
    <a class="brand" href="/"><b>taller</b>abierto<span>.mx</span></a>
    <nav class="nav-links" aria-label="Navegación principal">
      <a href="/oficios"<?= str_starts_with((string) $ruta, '/oficios') ? ' aria-current="page"' : '' ?>>Oficios</a>
      <a href="/buscar"<?= str_starts_with((string) $ruta, '/buscar') ? ' aria-current="page"' : '' ?>>Buscar maestros</a>
      <a href="/como-funciona"<?= str_starts_with((string) $ruta, '/como-funciona') ? ' aria-current="page"' : '' ?>>Cómo funciona</a>
      <a href="/publicar"<?= str_starts_with((string) $ruta, '/publicar') ? ' aria-current="page"' : '' ?>>Publica tu oficio</a>
    </nav>
    <a class="btn solid" href="/publicar">Publicar mi perfil</a>
  </div>
</header>

<main id="contenido">
<?php if ($exito): ?><div class="wrap" style="padding-top:18px"><div class="flash" role="status"><?= e($exito) ?></div></div><?php endif; ?>
<?php if ($error): ?><div class="wrap" style="padding-top:18px"><div class="flash error" role="alert"><?= e($error) ?></div></div><?php endif; ?>
<?= $contenido ?>
</main>

<footer class="footer">
  <div class="wrap">
    <div class="foot-grid">
      <div>
        <div class="foot-brand">tallerabierto<span style="font-family:var(--mono);font-size:10px;color:var(--barro-oscuro)">.mx</span></div>
        <p>El directorio abierto de los oficios de México. Manos mexicanas, trabajo bien hecho y herramientas para vivir de lo que sabes hacer.</p>
      </div>
      <div>
        <h4>Oficios</h4>
        <ul>
          <li><a href="/oficios">Todos los oficios</a></li>
          <li><a href="/oficios/herreria">Herrería</a></li>
          <li><a href="/oficios/carpinteria">Carpintería</a></li>
          <li><a href="/oficios/electricidad">Electricidad</a></li>
          <li><a href="/oficios/panaderia">Panadería</a></li>
          <li><a href="/oficios/plomeria">Plomería</a></li>
        </ul>
      </div>
      <div>
        <h4>Cobertura</h4>
        <ul>
          <li><a href="/buscar">Todo México</a></li>
          <li><a href="/publicar">Publica desde tu ciudad</a></li>
          <li><a href="/buscar?verificados=1">Solo maestros verificados</a></li>
        </ul>
      </div>
      <div>
        <h4>TallerAbierto</h4>
        <ul>
          <li><a href="/publicar">Publica tu perfil</a></li>
          <li><a href="/buscar">Buscar maestros</a></li>
          <li><a href="/como-funciona">Cómo funciona</a></li>
          <li><a href="/confianza">Confianza y verificación</a></li>
          <li><a href="/sobre">Sobre TallerAbierto</a></li>
          <li><a href="/contacto">Contacto</a></li>
          <li><a href="/apoya">Apoya la campaña</a></li>
          <li><a href="/panel/entrar">Entrar a mi panel</a></li>
          <li><a href="/salud">Estado del servicio</a></li>
        </ul>
      </div>
    </div>
    <div class="legal">
      <span>© 2026 TallerAbierto.mx · Hecho en México</span>
      <span><a href="/aviso-de-privacidad">Aviso de privacidad</a> · <a href="/terminos">Términos</a> · <a href="/creditos">Créditos de fotos</a></span>
    </div>
  </div>
</footer>

<nav class="bottom-nav" aria-label="Navegación rápida">
  <a href="/oficios"<?= str_starts_with((string) $ruta, '/oficios') ? ' class="activo" aria-current="page"' : '' ?>>
    <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
    Oficios
  </a>
  <a href="/buscar"<?= str_starts_with((string) $ruta, '/buscar') ? ' class="activo" aria-current="page"' : '' ?>>
    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
    Buscar
  </a>
  <a href="/publicar"<?= str_starts_with((string) $ruta, '/publicar') ? ' class="activo" aria-current="page"' : '' ?>>
    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
    Publicar
  </a>
  <a href="<?= !empty($_SESSION['maestro_id']) ? '/panel' : '/panel/entrar' ?>"<?= str_starts_with((string) $ruta, '/panel') ? ' class="activo" aria-current="page"' : '' ?>>
    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.6-7 8-7s8 3 8 7"/></svg>
    Mi panel
  </a>
</nav>
</body>
</html>
