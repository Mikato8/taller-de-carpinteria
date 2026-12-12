<?php
/** @var string $contenido */
/** @var string $titulo */
/** @var string $ruta */
/** @var array<string,mixed> $taller */
use TallerAbierto\Core\Sesion;
$exito = Sesion::flash('exito');
$error = Sesion::flash('error');
$nombre = trim((string) ($taller['responsable'] ?? '')) !== '' ? $taller['responsable'] : $taller['nombre'];
$nivel = (int) ($taller['ver_nivel'] ?? 0);
?><!DOCTYPE html>
<html lang="es-MX">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($titulo ?? 'Mi panel · TallerAbierto') ?></title>
<meta name="robots" content="noindex, nofollow">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,300..900;1,9..144,300..900&family=Archivo:wght@400;500;600;700&family=Spline+Sans+Mono:wght@400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= asset('portal.css') ?>">
<link rel="stylesheet" href="<?= asset('panel.css') ?>">
<link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'><rect width='32' height='32' fill='%232F7FD1'/><text x='16' y='23' font-size='18' text-anchor='middle' fill='%23FFFFFF' font-family='Georgia'>t</text></svg>">
</head>
<body class="panel-body">
<a class="saltar" href="#contenido">Saltar al contenido</a>
<header class="panel-top">
  <div class="panel-top-in">
    <a class="brand" href="/panel"><b>taller</b>abierto<span>panel</span></a>
    <div class="panel-top-acciones">
      <a class="btn" href="/taller/<?= e($taller['slug']) ?>" target="_blank" rel="noopener">Ver mi perfil público</a>
      <a class="panel-salir" href="/panel/salir">Salir</a>
    </div>
  </div>
</header>

<div class="panel-shell">
  <aside class="panel-side">
    <div class="panel-identidad">
      <span class="avatar" aria-hidden="true"><?= e(iniciales((string) $nombre)) ?></span>
      <div>
        <b><?= e($nombre) ?></b>
        <span><?= e($taller['oficio']) ?></span>
      </div>
    </div>
    <div class="panel-verif <?= !empty($taller['es_demo']) ? 'demo' : (!empty($taller['correo_verificado_en']) ? 'ok' : '') ?>">
      <?= !empty($taller['es_demo']) ? 'Perfil de ejemplo' : (!empty($taller['correo_verificado_en']) ? ($nivel > 0 ? 'Verificación nivel ' . $nivel : 'Correo verificado') : 'Correo pendiente') ?>
      <a href="/confianza">Cómo funciona</a>
    </div>
    <nav class="panel-nav" aria-label="Navegación del panel">
      <a href="/panel"<?= $ruta === '/panel' ? ' class="activo"' : '' ?>>Resumen</a>
      <a href="/panel/solicitudes"<?= str_starts_with((string) $ruta, '/panel/solicitudes') ? ' class="activo"' : '' ?>>Solicitudes</a>
      <a href="/panel/resenas"<?= str_starts_with((string) $ruta, '/panel/resenas') ? ' class="activo"' : '' ?>>Reseñas</a>
      <a href="/panel/perfil"<?= str_starts_with((string) $ruta, '/panel/perfil') ? ' class="activo"' : '' ?>>Mi perfil</a>
    </nav>
    <div class="panel-ayuda">
      <b>¿Necesitas ayuda?</b>
      <p>Escríbenos y te apoyamos con tu verificación o con una solicitud.</p>
      <a href="mailto:informes@tallerabierto.mx">informes@tallerabierto.mx</a>
    </div>
  </aside>

  <main class="panel-main" id="contenido">
    <?php if ($exito): ?><div class="flash"><?= e($exito) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="flash error"><?= e($error) ?></div><?php endif; ?>
    <?= $contenido ?>
  </main>
</div>
</body>
</html>
