<?php
/** @var array{id:int,nombre:string,correo:string,rol:string} $usuario */
/** @var array<string,mixed>|null $boceto */
$id = $boceto['id'] ?? 0;
?>
<!doctype html>
<html lang="es-MX">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="<?= e(\App\Core\Csrf::token()) ?>">
    <title><?= $boceto ? 'Editar boceto' : 'Nuevo boceto' ?> — TallerAbierto</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/assets/estilos.css?v=<?= e((string) config('version')) ?>">
    <link rel="stylesheet" href="/assets/editor.css?v=<?= e((string) config('version')) ?>">
    <link rel="stylesheet" href="/assets/boceto.css?v=<?= e((string) config('version')) ?>">
</head>
<body class="editor boceto-pagina" data-boceto-id="<?= (int) $id ?>">
    <header class="cabecera">
        <a class="marca" href="/">
            <span class="marca-icono" aria-hidden="true"></span>
            TallerAbierto
        </a>
        <div class="cabecera-acciones">
            <span class="usuario"><?= e($usuario['nombre']) ?></span>
            <a class="boton secundario pequeno" href="/bocetos">Mis bocetos</a>
            <a class="boton secundario pequeno" href="/disenador">Diseñador</a>
            <a class="boton secundario pequeno" href="/plantillas">Plantillas</a>
            <a class="boton secundario pequeno" href="/diagnostico">Diagnóstico</a>
            <a class="boton secundario pequeno" href="/biblioteca">Biblioteca</a>
            <form method="post" action="/salir" class="salir">
                <?= csrfCampo() ?>
                <button type="submit" class="boton secundario pequeno">Salir</button>
            </form>
        </div>
    </header>

    <main class="boceto-wrap">
        <div class="boceto-cab">
            <div>
                <p class="eyebrow">Fase 2 · foto de referencia</p>
                <h1>Boceto y trazos</h1>
                <p class="boceto-sub">1) sube la foto · 2) calibra una medida conocida · 3) traza rectángulos o líneas en mm · 4) guarda.</p>
            </div>
            <div class="boceto-guardar">
                <input id="nombre" type="text" maxlength="160" value="<?= e((string) ($boceto['nombre'] ?? 'Boceto sin título')) ?>" aria-label="Nombre del boceto">
                <button type="button" class="boton" id="guardar">Guardar boceto</button>
            </div>
        </div>

        <div class="boceto-grid">
            <section class="boceto-panel">
                <div id="sin-foto" class="sin-foto">
                    <h2>Sube una foto del espacio o de la idea</h2>
                    <p>JPG, PNG o WebP · máximo 15 MB. Una foto frontal o de la pared ayuda a calibrar mejor.</p>
                    <input id="foto" type="file" accept="image/jpeg,image/png,image/webp" required>
                    <button type="button" class="boton" id="subir">Subir foto</button>
                    <p id="subir-estado" class="boceto-estado" role="status"></p>
                </div>

                <div id="lienzo-caja" class="lienzo-caja" hidden>
                    <canvas id="lienzo" aria-label="Foto de referencia con trazos"></canvas>
                </div>
            </section>

            <aside class="boceto-panel boceto-herramientas">
                <div class="herramientas-grupo">
                    <h2>Herramientas</h2>
                    <p class="pista">Primero calibra. Luego traza sobre la foto; las medidas se guardan en milímetros.</p>
                    <div class="herramientas-botones">
                        <button type="button" class="boton secundario pequeno" data-modo="calibrar">Calibrar</button>
                        <button type="button" class="boton secundario pequeno" data-modo="rect">Rectángulo</button>
                        <button type="button" class="boton secundario pequeno" data-modo="linea">Línea</button>
                    </div>
                    <p id="calibracion-estado" class="boceto-estado">Sin calibrar.</p>
                </div>

                <div class="herramientas-grupo">
                    <h2>Medidas del espacio</h2>
                    <div class="medidas-grid">
                        <label>Ancho (mm) <input id="espacio-ancho" type="number" min="1" step="1" inputmode="numeric"></label>
                        <label>Alto (mm) <input id="espacio-alto" type="number" min="1" step="1" inputmode="numeric"></label>
                        <label>Fondo (mm) <input id="espacio-fondo" type="number" min="1" step="1" inputmode="numeric"></label>
                    </div>
                </div>

                <div class="herramientas-grupo">
                    <h2>Edición</h2>
                    <div class="herramientas-botones">
                        <button type="button" class="boton secundario pequeno" id="deshacer">Deshacer</button>
                        <button type="button" class="boton secundario pequeno" id="limpiar">Borrar trazos</button>
                    </div>
                    <p id="boceto-estado" class="boceto-estado" role="status"></p>
                </div>

                <div class="herramientas-grupo">
                    <h2>Cómo calibrar</h2>
                    <ol class="boceto-pasos">
                        <li>Pulsa <strong>Calibrar</strong> y traza una línea sobre algo que sepas que mide, por ejemplo el ancho de una puerta.</li>
                        <li>Escribe cuántos milímetros mide esa línea real.</li>
                        <li>La escala queda fija; ahora los rectángulos y líneas salen en mm.</li>
                    </ol>
                </div>
            </aside>
        </div>
    </main>

    <footer class="pie">
        <p>TallerAbierto · Fase 2 · foto y trazos</p>
        <p>El trazo es una referencia, no un plano certificado · no indexar</p>
    </footer>

    <script src="/assets/boceto.js?v=<?= e((string) config('version')) ?>" defer></script>
</body>
</html>
