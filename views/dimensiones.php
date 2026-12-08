<?php
/** @var string $q */
/** @var string $tipo */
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
    <title>Medidas extraídas — TallerAbierto</title>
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
            <a class="boton secundario pequeno" href="/conocimiento/piezas">Piezas</a>
            <a class="boton secundario pequeno" href="/plantillas">Planos</a>
            <?php if ($usuario !== null): ?><span class="usuario"><?= e($usuario['nombre']) ?></span><?php endif; ?>
        </div>
    </header>

    <main class="conocimiento-wrap">
        <div class="conocimiento-cab">
            <p class="eyebrow">Del texto a las medidas</p>
            <h1>Medidas extraídas</h1>
            <p class="conocimiento-sub">Estos son candidatos de medida detectados en los libros, no planos terminados. Sirven para investigar y preparar un plano editable; verifica siempre la fuente y la página.</p>
        </div>

        <div class="conocimiento-stats">
            <div><b><?= number_format($estadisticas['dimensiones']) ?></b><span>medidas registradas</span></div>
            <div><b><?= number_format($estadisticas['fuentes']) ?></b><span>fuentes con medidas</span></div>
            <div><b><?= number_format($estadisticas['planos']) ?></b><span>fragmentos de planos</span></div>
        </div>

        <form class="conocimiento-buscador conocimiento-filtros" method="get" action="/conocimiento/dimensiones">
            <label for="q">Buscar en el contexto</label>
            <div>
                <input id="q" name="q" type="search" value="<?= e($q) ?>" placeholder="Ej. silla, cama, cocina" maxlength="120">
                <select name="tipo" aria-label="Tipo de medida">
                    <option value="">Todas las medidas</option>
                    <?php foreach (['ancho' => 'Ancho', 'alto' => 'Alto', 'fondo' => 'Fondo', 'largo' => 'Largo', 'espesor' => 'Espesor', 'diametro' => 'Diámetro', 'otro' => 'Sin clasificar'] as $valor => $texto): ?>
                        <option value="<?= e($valor) ?>"<?= $tipo === $valor ? ' selected' : '' ?>><?= e($texto) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="boton">Filtrar</button>
            </div>
        </form>

        <?php if (!empty($_GET['error'])): ?>
            <p class="conocimiento-error"><?= e((string) $_GET['error']) ?></p>
        <?php endif; ?>

        <p class="conocimiento-aviso">También puedes revisar las <a href="/conocimiento/piezas">piezas ya agrupadas</a>.</p>
        <p class="conocimiento-conteo"><?= count($filas) ?> medidas visibles<?= $q !== '' ? ' para «' . e($q) . '»' : '' ?>. Marca las que quieras convertir en piezas.</p>

        <form method="post" action="/planes/desde-dimensiones" class="dimensiones-form">
            <?= csrfCampo() ?>
            <div class="dimensiones-acciones">
                <button type="submit" class="boton">Crear borrador de plano con las seleccionadas</button>
                <span>Se abrirá el editor con una pieza por medida. Revisa y completa antes de fabricar.</span>
            </div>
            <div class="dimensiones-tabla-caja">
                <table class="dimensiones-tabla">
                    <thead><tr><th></th><th>Medida</th><th>Tipo</th><th>Fuente</th><th>Contexto</th></tr></thead>
                    <tbody>
                    <?php foreach ($filas as $f): ?>
                        <tr>
                            <td><input type="checkbox" name="medida[]" value="<?= (int) $f['id'] ?>" aria-label="Seleccionar medida <?= (int) $f['valor_mm'] ?> mm"></td>
                            <td class="dim-valor"><?= number_format((int) $f['valor_mm']) ?> mm</td>
                            <td><?= e((string) $f['tipo']) ?></td>
                            <td><?= e((string) $f['fuente_nombre']) ?><?= $f['pagina'] !== null ? '<br><small>p. ' . (int) $f['pagina'] . '</small>' : '' ?></td>
                            <td class="dim-contexto"><?= e(mb_substr((string) $f['contexto'], 0, 260)) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </form>
        <p class="conocimiento-aviso">El OCR puede confundir números. Usa estos datos como pista y confirma con el libro original antes de cortar.</p>
    </main>

    <footer class="pie">
        <p>TallerAbierto · dimensiones extraídas · conocimiento con fuente</p>
        <p>No sustituye un plano verificado · no indexar</p>
    </footer>
</body>
</html>
