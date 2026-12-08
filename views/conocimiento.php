<?php
/** @var string $q */
/** @var list<array{documento:string,pagina:int|null,texto:string}> $resultados */
/** @var array<string,int> $estadisticas */
/** @var array{id:int,nombre:string}|null $usuario */
?>
<!doctype html>
<html lang="es-MX">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Conocimiento de carpintería — TallerAbierto</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/assets/estilos.css?v=<?= e((string) config('version')) ?>">
    <link rel="stylesheet" href="/assets/editor.css?v=<?= e((string) config('version')) ?>">
    <link rel="stylesheet" href="/assets/conocimiento.css?v=<?= e((string) config('version')) ?>">
</head>
<body class="editor conocimiento-pagina">
    <header class="cabecera">
        <a class="marca" href="/"><span class="marca-icono" aria-hidden="true"></span>TallerAbierto</a>
        <div class="cabecera-acciones">
            <a class="boton secundario pequeno" href="/plantillas">Planos</a>
            <a class="boton secundario pequeno" href="/disenador">Diseñador</a>
            <a class="boton secundario pequeno" href="/biblioteca">Asistente</a>
            <?php if ($usuario !== null): ?><span class="usuario"><?= e($usuario['nombre']) ?></span><?php else: ?><a class="boton secundario pequeno" href="/entrar?volver=/conocimiento">Entrar</a><?php endif; ?>
        </div>
    </header>

    <main class="conocimiento-wrap">
        <div class="conocimiento-cab">
            <p class="eyebrow">Conocimiento compartido</p>
            <h1>Lo que saben los libros,<br><em>al alcance de tu taller.</em></h1>
            <p class="conocimiento-sub">Busca técnicas, medidas y conceptos en el corpus de manuales. La IA cita el libro y la página; No mostramos los PDFs completos: solo conocimiento útil con fuente.</p>
        </div>

        <div class="conocimiento-stats">
            <div><b><?= number_format($estadisticas['corpus']) ?></b><span>fragmentos de conocimiento</span></div>
            <div><b><?= number_format($estadisticas['fuentes']) ?></b><span>fuentes citables</span></div>
            <div><b><?= number_format($estadisticas['dimensiones']) ?></b><span>medidas extraídas</span></div>
            <div><b><?= number_format($estadisticas['planos']) ?></b><span>fragmentos con planos</span></div>
        </div>

        <form class="conocimiento-buscador" method="get" action="/conocimiento">
            <label for="q">¿Qué quieres aprender o resolver?</label>
            <div>
                <input id="q" name="q" type="search" value="<?= e($q) ?>" placeholder="Ej. caja y espiga, medidas de silla, barniz al agua" maxlength="200">
                <button type="submit" class="boton">Buscar en los libros</button>
            </div>
        </form>

        <?php if ($q === ''): ?>
            <section class="conocimiento-guia">
                <h2>Empieza por una técnica o por una medida</h2>
                <div class="conocimiento-ejemplos">
                    <a href="/conocimiento?q=ensamble%20caja%20y%20espiga">Ensamble caja y espiga</a>
                    <a href="/conocimiento?q=medidas%20de%20silla">Medidas de silla</a>
                    <a href="/conocimiento?q=barniz%20al%20agua">Barniz al agua</a>
                    <a href="/conocimiento?q=melamina%20cocina">Melamina para cocina</a>
                    <a href="/conocimiento?q=torno%20de%20madera">Torno de madera</a>
                    <a href="/conocimiento/piezas">Piezas agrupadas</a>
                </div>
                <p class="conocimiento-aviso">También puedes ver las <a href="/conocimiento/dimensiones">medidas extraídas de los libros</a> para llevarlas a un plano.</p>
            </section>
        <?php else: ?>
            <div class="conocimiento-resultados-cab">
                <h2><?= count($resultados) ?> referencias para «<?= e($q) ?>»</h2>
                <a class="boton secundario pequeno" href="/conocimiento/dimensiones?q=<?= e(urlencode($q)) ?>">Ver medidas relacionadas</a>
            </div>
            <?php if ($resultados === []): ?>
                <div class="planos-vacio">
                    <h2>No encontré referencias claras</h2>
                    <p>Prueba con una palabra más general o consulta al asistente de la biblioteca.</p>
                </div>
            <?php else: ?>
                <div class="conocimiento-resultados">
                    <?php foreach ($resultados as $r): ?>
                        <article class="conocimiento-resultado">
                            <p class="conocimiento-fuente"><?= e($r['documento']) ?><?= $r['pagina'] !== null ? ' · página ' . (int) $r['pagina'] : '' ?></p>
                            <p><?= e(mb_substr($r['texto'], 0, 700)) ?><?= mb_strlen($r['texto']) > 700 ? '…' : '' ?></p>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <p class="conocimiento-aviso">
            Los libros se usan como referencia interna para razonar y citar. No se redistribuyen los PDFs ni se garantiza que el OCR sea perfecto: confirma siempre las medidas en el taller.
        </p>
    </main>

    <footer class="pie">
        <p>TallerAbierto · conocimiento de carpintería · citas con fuente</p>
        <p>Milímetros, pesos mexicanos y verificación en obra · no indexar</p>
    </footer>
</body>
</html>
