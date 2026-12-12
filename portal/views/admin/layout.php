<?php
/** @var string $contenido */
/** @var string $titulo */
/** @var string $descripcion */
/** @var string $csrf */
/** @var string $ruta */
use TallerAbierto\Core\Sesion;
$exito = Sesion::flash('exito');
$error = Sesion::flash('error');
?><!DOCTYPE html>
<html lang="es-MX">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($titulo ?? 'Panel · TallerAbierto') ?></title>
<meta name="description" content="<?= e($descripcion ?? '') ?>">
<meta name="robots" content="noindex, nofollow">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,300..900;1,9..144,300..900&family=Archivo:wght@400;500;600;700&family=Spline+Sans+Mono:wght@400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= asset('portal.css') ?>">
</head>
<body>
<header class="nav admin-nav">
  <div class="wrap nav-in">
    <a class="brand" href="/admin"><b>taller</b>abierto<span>panel</span></a>
    <nav class="nav-links" aria-label="Navegación del panel">
      <a href="/admin"<?= $ruta === '/admin' ? ' aria-current="page"' : '' ?>>Panel</a>
      <a href="/admin/talleres"<?= str_starts_with((string) $ruta, '/admin/talleres') ? ' aria-current="page"' : '' ?>>Talleres</a>
      <a href="/admin/oficios"<?= str_starts_with((string) $ruta, '/admin/oficios') ? ' aria-current="page"' : '' ?>>Oficios</a>
      <a href="/admin/contactos"<?= str_starts_with((string) $ruta, '/admin/contactos') ? ' aria-current="page"' : '' ?>>Solicitudes</a>
      <a href="/" target="_blank" rel="noopener">Ver sitio ↗</a>
    </nav>
    <form method="post" action="/admin/salir" style="margin:0">
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
      <button class="btn" type="submit" style="padding:9px 14px;font-size:13.5px">Salir</button>
    </form>
  </div>
</header>
<main id="contenido">
<?php if ($exito): ?><div class="wrap" style="padding-top:18px"><div class="flash"><?= e($exito) ?></div></div><?php endif; ?>
<?php if ($error): ?><div class="wrap" style="padding-top:18px"><div class="flash error"><?= e($error) ?></div></div><?php endif; ?>
<?= $contenido ?>
</main>
<footer class="footer" style="margin-top:40px">
  <div class="wrap legal" style="border:0;padding:0 20px;margin:0">
    <span>Panel de administración · TallerAbierto.mx</span>
    <span>Datos personales tratados conforme al aviso de privacidad (LFPDPPP)</span>
  </div>
</footer>
</body>
</html>
