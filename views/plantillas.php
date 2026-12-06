<?php
/** @var array<string,array<string,mixed>> $plantillas */
/** @var array{id:int,nombre:string}|null $usuario */
?>
<!doctype html>
<html lang="es-MX">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Plantillas — TallerAbierto</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/assets/estilos.css?v=<?= e((string) config('version')) ?>">
    <link rel="stylesheet" href="/assets/editor.css?v=<?= e((string) config('version')) ?>">
    <link rel="stylesheet" href="/assets/plantilla.css?v=<?= e((string) config('version')) ?>">
</head>
<body class="editor plantillas-pagina">
    <header class="cabecera">
        <a class="marca" href="/">
            <span class="marca-icono" aria-hidden="true"></span>
            TallerAbierto
        </a>
        <div class="cabecera-acciones">
            <?php if ($usuario !== null): ?><span class="usuario"><?= e($usuario['nombre']) ?></span><?php endif; ?>
            <a class="boton secundario pequeno" href="/disenador">Diseñador</a>
            <?php if ($usuario !== null): ?>
                <a class="boton secundario pequeno" href="/mis-disenos">Mis diseños</a>
                <a class="boton secundario pequeno" href="/diagnostico">Diagnóstico</a>
            <a class="boton secundario pequeno" href="/planes">Planos</a>
            <?php else: ?>
                <a class="boton secundario pequeno" href="/entrar?volver=/plantillas">Entrar</a>
            <?php endif; ?>
        </div>
    </header>

    <main class="plantilla-wrap">
        <div class="plantilla-cab">
            <div>
                <p class="eyebrow">Mi taller · piezas y planos base</p>
                <h1>Plantillas Arquinube</h1>
                <p class="plantilla-sub">Cuatro muebles con su lista de piezas real en milímetros. Abre una plantilla, elige material y acabado, y calcula despiece, cortes, costos y PDF con el mismo motor del diseñador.</p>
            </div>
        </div>

        <div class="plantillas-grid">
            <?php foreach ($plantillas as $clave => $p): ?>
                <article class="plantilla-card">
                    <div class="plantilla-card-cab">
                        <span class="plantilla-tipo"><?= e((string) ($p['fuente'] ?? 'Arquinube')) ?></span>
                        <h2><?= e((string) $p['nombre']) ?></h2>
                    </div>
                    <p class="plantilla-desc"><?= e((string) $p['descripcion']) ?></p>
                    <dl class="plantilla-datos">
                        <div><dt>Medidas</dt><dd><?= (int) $p['dimensiones']['ancho_mm'] ?> × <?= (int) $p['dimensiones']['alto_mm'] ?> × <?= (int) $p['dimensiones']['fondo_mm'] ?> mm</dd></div>
                        <div><dt>Piezas</dt><dd><?= count($p['piezas']) ?> tipos</dd></div>
                        <div><dt>Fuente</dt><dd><?= e((string) $p['fuente']) ?><?= (int) $p['pagina_fuente'] > 0 ? ' · p. ' . (int) $p['pagina_fuente'] : '' ?></dd></div>
                    </dl>
                    <a class="boton" href="/plantilla?clave=<?= e((string) $clave) ?>">Abrir plantilla</a>
                </article>
            <?php endforeach; ?>
        </div>

        <p class="plantilla-nota">Las plantillas provienen de los manuales Arquinube/TocoMadera (Creative Commons BY-SA). Revisa la guía general antes de cortar; las medidas son de referencia y deben verificarse en obra.</p>
    </main>

    <footer class="pie">
        <p>TallerAbierto · Fase 3 · plantillas de muebles</p>
        <p>Milímetros y pesos mexicanos · no indexar</p>
    </footer>
</body>
</html>
