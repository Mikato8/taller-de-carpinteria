<?php
/** @var array<string,array<string,mixed>> $plantillas */
/** @var array{id:int,nombre:string}|null $usuario */
/** @var string $q */
/** @var string $categoria */
/** @var string $dificultad */
/** @var array<string,bool> $categorias */
/** @var array<string,bool> $dificultades */
/** @var list<array<string,mixed>> $planesPublicos */
?>
<!doctype html>
<html lang="es-MX">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Biblioteca de planos — TallerAbierto</title>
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
            <a class="boton secundario pequeno" href="/conocimiento">Conocimiento</a>
            <a class="boton secundario pequeno" href="/razonar">Razonar</a>
            <a class="boton secundario pequeno" href="/planes">Mis planos</a>
            <?php if ($usuario === null): ?><a class="boton secundario pequeno" href="/entrar?volver=/plantillas">Entrar</a><?php endif; ?>
        </div>
    </header>

    <main class="plantilla-wrap">
        <div class="plantilla-cab">
            <div>
                <p class="eyebrow">Planes completos, no solo modelos</p>
                <h1>Biblioteca de planos</h1>
                <p class="plantilla-sub">Cada plano incluye piezas con medidas, despiece, cortes, materiales, costos, pasos de armado y PDF. Abre uno, elige material y calcula tu versión.</p>
            </div>
            <a class="boton" href="/planes/editor">+ Crear mi plano</a>
        </div>

        <form class="biblioteca-filtros" method="get" action="/plantillas">
            <label class="biblioteca-buscar">Buscar
                <input type="search" name="q" value="<?= e($q) ?>" placeholder="mesa, cama, ropero, silla…">
            </label>
            <label>Categoría
                <select name="categoria">
                    <option value="">Todas</option>
                    <?php foreach (array_keys($categorias) as $cat): ?>
                        <option value="<?= e($cat) ?>"<?= $categoria === $cat ? ' selected' : '' ?>><?= e($cat) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Nivel
                <select name="dificultad">
                    <option value="">Todos</option>
                    <?php foreach (array_keys($dificultades) as $nivel): ?>
                        <option value="<?= e($nivel) ?>"<?= $dificultad === $nivel ? ' selected' : '' ?>><?= e($nivel) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <button type="submit" class="boton">Filtrar</button>
            <?php if ($q !== '' || $categoria !== '' || $dificultad !== ''): ?>
                <a class="boton secundario" href="/plantillas">Limpiar</a>
            <?php endif; ?>
        </form>

        <p class="biblioteca-conteo"><?= count($plantillas) ?> plan<?= count($plantillas) === 1 ? '' : 'es' ?> en la biblioteca<?= $q !== '' ? ' para «' . e($q) . '»' : '' ?>.</p>

        <?php if ($plantillas === []): ?>
            <div class="planos-vacio">
                <h2>No encontramos planos con ese filtro</h2>
                <p>Prueba con otra categoría o limpia la búsqueda.</p>
                <a class="boton" href="/plantillas">Ver todos</a>
            </div>
        <?php else: ?>
            <div class="plantillas-grid">
                <?php foreach ($plantillas as $clave => $p): ?>
                    <article class="plantilla-card">
                        <div class="plantilla-card-cab">
                            <span class="plantilla-tipo"><?= e((string) ($p['categoria'] ?? 'Plano')) ?> · <?= e((string) ($p['dificultad'] ?? 'Sin nivel')) ?></span>
                            <span class="plan-completo">Plan completo</span>
                            <h2><?= e((string) $p['nombre']) ?></h2>
                        </div>
                        <p class="plantilla-desc"><?= e((string) $p['descripcion']) ?></p>
                        <dl class="plantilla-datos">
                            <div><dt>Medidas</dt><dd><?= (int) $p['dimensiones']['ancho_mm'] ?> × <?= (int) $p['dimensiones']['alto_mm'] ?> × <?= (int) $p['dimensiones']['fondo_mm'] ?> mm</dd></div>
                            <div><dt>Piezas</dt><dd><?= count($p['piezas']) ?> tipos · despiece y cortes</dd></div>
                            <div><dt>Incluye</dt><dd>Costos, pasos y PDF</dd></div>
                            <div><dt>Fuente</dt><dd><?= e((string) $p['fuente']) ?><?= (int) $p['pagina_fuente'] > 0 ? ' · p. ' . (int) $p['pagina_fuente'] : '' ?></dd></div>
                        </dl>
                        <a class="boton" href="/plantilla?clave=<?= e((string) $clave) ?>">Abrir plano</a>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if ($planesPublicos !== []): ?>
            <section class="biblioteca-comunidad">
                <div class="plantilla-cab">
                    <div>
                        <p class="eyebrow">Planos de la comunidad</p>
                        <h2>Planos hechos con el editor</h2>
                    </div>
                </div>
                <div class="plantillas-grid">
                    <?php foreach ($planesPublicos as $p): ?>
                        <article class="plantilla-card">
                            <div class="plantilla-card-cab">
                                <span class="plantilla-tipo"><?= e((string) $p['categoria']) ?></span>
                                <h2><?= e((string) $p['nombre']) ?></h2>
                            </div>
                            <p class="plantilla-desc"><?= e((string) ($p['descripcion'] ?: 'Plano paramétrico publicado por la comunidad.')) ?></p>
                            <a class="boton" href="/plano?clave=<?= e((string) $p['clave']) ?>">Abrir plano</a>
                        </article>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <p class="plantilla-nota">Los planos base provienen de Arquinube/TocoMadera y Ana White, con atribución. Los planos de la comunidad son responsabilidad de quien los publica. Revisa medidas y seguridad antes de cortar.</p>
    </main>

    <footer class="pie">
        <p>TallerAbierto · biblioteca de planos · milímetros y MXN</p>
        <p>Planes completos para taller y principiantes · no indexar</p>
    </footer>
</body>
</html>
