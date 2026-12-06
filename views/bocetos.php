<?php
/** @var array{id:int,nombre:string,correo:string,rol:string} $usuario */
/** @var list<array<string,mixed>> $bocetos */
?>
<!doctype html>
<html lang="es-MX">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="<?= e(\App\Core\Csrf::token()) ?>">
    <title>Bocetos — TallerAbierto</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/assets/estilos.css?v=<?= e((string) config('version')) ?>">
    <link rel="stylesheet" href="/assets/editor.css?v=<?= e((string) config('version')) ?>">
    <link rel="stylesheet" href="/assets/boceto.css?v=<?= e((string) config('version')) ?>">
</head>
<body class="editor bocetos-pagina">
    <header class="cabecera">
        <a class="marca" href="/">
            <span class="marca-icono" aria-hidden="true"></span>
            TallerAbierto
        </a>
        <div class="cabecera-acciones">
            <span class="usuario"><?= e($usuario['nombre']) ?></span>
            <a class="boton secundario pequeno" href="/disenador">Diseñador</a>
            <a class="boton secundario pequeno" href="/plantillas">Plantillas</a>
            <a class="boton secundario pequeno" href="/diagnostico">Diagnóstico</a>
            <a class="boton secundario pequeno" href="/biblioteca">Biblioteca</a>
            <a class="boton secundario pequeno" href="/mis-disenos">Mis diseños</a>
            <form method="post" action="/salir" class="salir">
                <?= csrfCampo() ?>
                <button type="submit" class="boton secundario pequeno">Salir</button>
            </form>
        </div>
    </header>

    <main class="boceto-wrap">
        <div class="boceto-cab">
            <div>
                <p class="eyebrow">Mi taller · del espacio al mueble</p>
                <h1>Bocetos sobre foto</h1>
                <p class="boceto-sub">Sube una foto del espacio o de una idea, calibra una medida conocida y traza rectángulos y líneas en milímetros. Sin IA: tú mandas sobre la foto.</p>
            </div>
            <a class="boton" href="/boceto">Nuevo boceto</a>
        </div>

        <?php if ($bocetos === []): ?>
            <div class="boceto-vacio">
                <h2>Todavía no hay bocetos.</h2>
                <p>Sube una foto, calibra con una medida real y marca el mueble que quieres fabricar.</p>
                <a class="boton" href="/boceto">Crear el primero</a>
            </div>
        <?php else: ?>
            <div class="bocetos-grid">
                <?php foreach ($bocetos as $b): ?>
                    <article class="boceto-card" data-id="<?= (int) $b['id'] ?>">
                        <a class="boceto-mini" href="/boceto?id=<?= (int) $b['id'] ?>">
                            <img src="/api/v1/bocetos/<?= (int) $b['id'] ?>/imagen" alt="Foto del boceto <?= e((string) $b['nombre']) ?>" loading="lazy">
                        </a>
                        <div class="boceto-meta">
                            <a href="/boceto?id=<?= (int) $b['id'] ?>"><strong><?= e((string) $b['nombre']) ?></strong></a>
                            <span><?= (int) $b['trazos'] ?> trazo<?= (int) $b['trazos'] === 1 ? '' : 's' ?> · <?= (int) $b['ancho_px'] ?> × <?= (int) $b['alto_px'] ?> px</span>
                            <button type="button" class="boceto-borrar" data-borrar="<?= (int) $b['id'] ?>">Borrar</button>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>

    <footer class="pie">
        <p>TallerAbierto · Fase 2 · foto y trazos</p>
        <p>Medidas en milímetros · no indexar</p>
    </footer>

    <script src="/assets/bocetos.js?v=<?= e((string) config('version')) ?>" defer></script>
</body>
</html>
