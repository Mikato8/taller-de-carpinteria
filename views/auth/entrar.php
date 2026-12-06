<?php /** @var string|null $error @var string $correo @var string $volver */ ?>
<!doctype html>
<html lang="es-MX">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Entrar — TallerAbierto</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/assets/estilos.css?v=<?= e((string) config('version')) ?>">
    <link rel="stylesheet" href="/assets/cuenta.css?v=<?= e((string) config('version')) ?>">
</head>
<body>
    <main class="cuenta-wrap">
        <div class="cuenta">
            <a class="marca" href="/">
                <span class="marca-icono" aria-hidden="true"></span>
                TallerAbierto
            </a>
            <h1>Entrar</h1>
            <p class="cuenta-sub">Tus diseños quedan guardados con su historial de versiones.</p>

            <?php if ($error !== null): ?>
                <p class="cuenta-error" role="alert"><?= e($error) ?></p>
            <?php endif; ?>

            <form method="post" action="/entrar">
                <?= csrfCampo() ?>
                <input type="hidden" name="volver" value="<?= e($volver) ?>">
                <div class="campo">
                    <label for="correo">Correo</label>
                    <input id="correo" name="correo" type="email" required autocomplete="email" value="<?= e($correo) ?>">
                </div>
                <div class="campo">
                    <label for="password">Contraseña</label>
                    <div class="campo-password">
                        <input id="password" name="password" type="password" required autocomplete="current-password" autocapitalize="off" spellcheck="false">
                        <button type="button" class="ver-password" data-ver-password aria-controls="password" aria-pressed="false" aria-label="Mostrar contraseña" title="Mostrar contraseña" hidden>Ver</button>
                    </div>
                </div>
                <button type="submit" class="boton ancho">Entrar</button>
            </form>

            <p class="cuenta-pie">
                ¿No tienes cuenta?
                <a href="/registro?volver=<?= e(urlencode($volver)) ?>">Crear una</a>
            </p>
        </div>
    </main>
    <script src="/assets/cuenta.js?v=<?= e((string) config('version')) ?>"></script>
</body>
</html>
