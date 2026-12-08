<?php
/** @var string $q */
/** @var list<array<string,mixed>> $filas */
/** @var array<string,int> $estadisticas */
/** @var array{id:int,nombre:string}|null $usuario */
?>
<!doctype html>
<html lang="es-MX">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Piezas agrupadas — TallerAbierto</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/assets/estilos.css?v=<?= e((string) config('version')) ?>">
    <link rel="stylesheet" href="/assets/editor.css?v=<?= e((string) config('version')) ?>">
    <link rel="stylesheet" href="/assets/conocimiento.css?v=<?= e((string) config('version')) ?>">
</head>
<body class="editor conocimiento-pagina">
    <header class="cabecera">
        <a class="marca" href="/"><span class="marca-icono" aria-hidden="true"></span>TallerAbierto</a>
        <div class="cabecera-acciones">
            <a class="boton secundario pequeno" href="/conocimiento">Conocimiento</a>
            <a class="boton secundario pequeno" href="/conocimiento/dimensiones">Medidas</a>
            <a class="boton secundario pequeno" href="/plantillas">Planos</a>
            <?php if ($usuario !== null): ?><span class="usuario"><?= e($usuario['nombre']) ?></span><?php endif; ?>
        </div>
    </header>

    <main class="conocimiento-wrap">
        <div class="conocimiento-cab">
            <p class="eyebrow">Del texto a las piezas</p>
            <h1>Piezas agrupadas</h1>
            <p class="conocimiento-sub">Candidatas detectadas en listas de despiece: nombre, cantidad y tres medidas. Revisa cada una contra el libro; el OCR y las tablas pueden confundir la cantidad o la pieza.</p>
        </div>

        <div class="conocimiento-stats">
            <div><b><?= number_format((int) $estadisticas['dimensiones']) ?></b><span>medidas crudas</span></div>
            <div><b><?= number_format(count($filas)) ?></b><span>piezas visibles</span></div>
            <div><b>3</b><span>medidas por pieza</span></div>
        </div>

        <form class="conocimiento-buscador" method="get" action="/conocimiento/piezas">
            <label for="q">Buscar pieza, fuente o contexto</label>
            <div>
                <input id="q" name="q" type="search" value="<?= e($q) ?>" placeholder="patas, travesaños, mesa…" maxlength="120">
                <button type="submit" class="boton">Buscar</button>
                <a class="boton secundario" href="/conocimiento/dimensiones">Ver medidas crudas</a>
            </div>
        </form>

        <?php if (!empty($_GET['error'])): ?>
            <p class="conocimiento-error"><?= e((string) $_GET['error']) ?></p>
        <?php endif; ?>

        <p class="conocimiento-conteo"><?= count($filas) ?> piezas visibles. Marca las que quieras llevar al borrador.</p>

        <form method="post" action="/planes/desde-piezas" class="dimensiones-form">
            <?= csrfCampo() ?>
            <div class="dimensiones-acciones">
                <button type="submit" class="boton">Crear borrador con las piezas seleccionadas</button>
                <span>Se abrirá el editor con nombre, cantidad y medidas. Ajusta y completa el ensamble antes de cortar.</span>
            </div>
            <div class="dimensiones-tabla-caja">
                <table class="dimensiones-tabla">
                    <thead><tr><th></th><th>Pieza</th><th>Cant.</th><th>Largo × ancho × espesor</th><th>Fuente</th><th>Contexto</th></tr></thead>
                    <tbody>
                    <?php foreach ($filas as $f): ?>
                        <tr>
                            <td><input type="checkbox" name="pieza[]" value="<?= (int) $f['id'] ?>" aria-label="Seleccionar <?= e((string) $f['nombre']) ?>"></td>
                            <td><strong><?= e((string) $f['nombre']) ?></strong><br><small><?= (int) round((float) $f['confianza'] * 100) ?>% confianza</small></td>
                            <td><?= (int) $f['cantidad'] ?></td>
                            <td class="dim-valor"><?= (int) $f['largo_mm'] ?> × <?= (int) $f['ancho_mm'] ?> × <?= (int) $f['espesor_mm'] ?> mm</td>
                            <td><?= e((string) $f['fuente_nombre']) ?><?= $f['pagina'] !== null ? '<br><small>p. ' . (int) $f['pagina'] . '</small>' : '' ?></td>
                            <td class="dim-contexto"><?= e(mb_substr((string) $f['contexto'], 0, 220)) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </form>
        <p class="conocimiento-aviso">Borrador, no plano terminado: confirma cantidades y completa las piezas que falten. La fuente y la página quedan en las notas del editor.</p>
    </main>

    <footer class="pie">
        <p>TallerAbierto · piezas candidatas · conocimiento con fuente</p>
        <p>Verifica el libro original antes de cortar · no indexar</p>
    </footer>
</body>
</html>
