<?php
/** @var array{id:int,nombre:string,correo:string,rol:string} $usuario */
/** @var list<array<string,mixed>> $disenos */
?>
<!doctype html>
<html lang="es-MX">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Mis diseños — TallerAbierto</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/assets/estilos.css?v=<?= e((string) config('version')) ?>">
    <link rel="stylesheet" href="/assets/editor.css?v=<?= e((string) config('version')) ?>">
</head>
<body class="editor">
    <header class="cabecera">
        <a class="marca" href="/">
            <span class="marca-icono" aria-hidden="true"></span>
            TallerAbierto
        </a>
        <div class="cabecera-acciones">
            <span class="usuario"><?= e($usuario['nombre']) ?></span>
            <a class="boton secundario pequeno" href="/bocetos">Bocetos</a>
            <a class="boton secundario pequeno" href="/plantillas">Plantillas</a>
            <a class="boton secundario pequeno" href="/planes">Planos</a>
            <a class="boton secundario pequeno" href="/diagnostico">Diagnóstico</a>
            <a class="boton secundario pequeno" href="/biblioteca">Biblioteca</a>
            <a class="boton secundario pequeno" href="/disenador">Nuevo diseño</a>
            <form method="post" action="/salir" class="salir">
                <?= csrfCampo() ?>
                <button type="submit" class="boton secundario pequeno">Salir</button>
            </form>
        </div>
    </header>

    <main class="lista-wrap">
        <div class="lista-cab">
            <div>
                <p class="eyebrow">Mi taller</p>
                <h1>Mis diseños</h1>
            </div>
            <p class="lista-nota">Cada guardado crea una versión nueva; el historial queda en la base.</p>
        </div>

        <?php if ($disenos === []): ?>
            <div class="vacio-caja">
                <h2>Todavía no hay diseños guardados.</h2>
                <p>Abre el diseñador, ajusta las medidas y guarda el primero.</p>
                <a class="boton" href="/disenador">Diseñar un clóset</a>
            </div>
        <?php else: ?>
            <div class="lista-disenos">
                <?php foreach ($disenos as $d): ?>
                    <a class="diseno-card" href="/disenador?id=<?= (int) $d['id'] ?>">
                        <span class="diseno-tipo"><?= e((string) $d['tipo_mueble']) ?> · v<?= (int) $d['version_actual'] ?></span>
                        <strong><?= e((string) $d['nombre']) ?></strong>
                        <span class="diseno-fecha"><?= e(date('d/m/Y H:i', strtotime((string) $d['actualizado_en']))) ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>

    <footer class="pie">
        <p>TallerAbierto · Fase 2 · diseños guardados</p>
        <p>Milímetros y pesos mexicanos · no indexar</p>
    </footer>
</body>
</html>
