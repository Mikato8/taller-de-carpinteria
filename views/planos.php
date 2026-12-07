<?php
/** @var list<array<string,mixed>> $planes */
/** @var array{id:int,nombre:string}|null $usuario */
?>
<!doctype html>
<html lang="es-MX">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Mis planos — TallerAbierto</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/assets/estilos.css?v=<?= e((string) config('version')) ?>">
    <link rel="stylesheet" href="/assets/editor.css?v=<?= e((string) config('version')) ?>">
    <link rel="stylesheet" href="/assets/planos.css?v=<?= e((string) config('version')) ?>">
</head>
<body class="editor planos-pagina">
    <header class="cabecera">
        <a class="marca" href="/"><span class="marca-icono" aria-hidden="true"></span>TallerAbierto</a>
        <div class="cabecera-acciones">
            <a class="boton secundario pequeno" href="/plantillas">Plantillas</a>
            <a class="boton secundario pequeno" href="/conocimiento">Conocimiento</a>
            <a class="boton secundario pequeno" href="/disenador">Diseñador</a>
            <?php if ($usuario !== null): ?><span class="usuario"><?= e($usuario['nombre']) ?></span><?php endif; ?>
        </div>
    </header>

    <main class="planos-wrap">
        <div class="planos-cab">
            <div>
                <p class="eyebrow">Planos paramétricos</p>
                <h1>Mis planos</h1>
                <p class="planos-sub">Crea un plano con medidas ajustables. El despiece, los cortes, los costos y el PDF se recalculan para cada talla.</p>
            </div>
            <a class="boton" href="/planes/editor">+ Nuevo plano</a>
        </div>

        <?php if ($planes === []): ?>
            <div class="planos-vacio">
                <h2>Todavía no tienes planos</h2>
                <p>Crea el primero con el editor: parámetros, piezas con fórmulas y pasos de armado.</p>
                <a class="boton" href="/planes/editor">Crear mi primer plano</a>
            </div>
        <?php else: ?>
            <div class="planos-grid">
                <?php foreach ($planes as $plan): ?>
                    <article class="plano-card">
                        <div class="plano-card-cab">
                            <span class="plano-cat"><?= e((string) $plan['categoria']) ?></span>
                            <?php if ((int) $plan['publico'] === 1): ?><span class="plano-publico">Público</span><?php else: ?><span class="plano-borrador">Privado</span><?php endif; ?>
                        </div>
                        <h2><?= e((string) $plan['nombre']) ?></h2>
                        <p class="plano-clave">/plano?clave=<?= e((string) $plan['clave']) ?></p>
                        <p class="plano-fecha">Actualizado: <?= e(date('d/m/Y H:i', strtotime((string) $plan['actualizado_en']))) ?></p>
                        <div class="plano-acciones">
                            <a class="boton secundario pequeno" href="/planes/editor?id=<?= (int) $plan['id'] ?>">Editar</a>
                            <?php if ((int) $plan['publico'] === 1): ?>
                                <a class="boton pequeno" href="/plano?clave=<?= e((string) $plan['clave']) ?>">Ver</a>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>

    <footer class="pie">
        <p>TallerAbierto · editor de planos · milímetros y MXN</p>
        <p>Los planos son tuyos; revisa medidas y seguridad antes de cortar.</p>
    </footer>
</body>
</html>
