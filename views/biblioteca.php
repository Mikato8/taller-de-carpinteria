<?php
/** @var array{id:int,nombre:string,correo:string,rol:string} $usuario */
/** @var list<array<string,mixed>> $documentos */
$fmtBytes = static function (int $bytes): string {
    if ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 1) . ' MB';
    }
    if ($bytes >= 1024) {
        return number_format($bytes / 1024, 0) . ' KB';
    }
    return $bytes . ' B';
};
?>
<!doctype html>
<html lang="es-MX">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="<?= e(\App\Core\Csrf::token()) ?>">
    <title>Biblioteca del taller — TallerAbierto</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/assets/estilos.css?v=<?= e((string) config('version')) ?>">
    <link rel="stylesheet" href="/assets/editor.css?v=<?= e((string) config('version')) ?>">
    <link rel="stylesheet" href="/assets/biblioteca.css?v=<?= e((string) config('version')) ?>">
</head>
<body class="editor biblio">
    <header class="cabecera">
        <a class="marca" href="/">
            <span class="marca-icono" aria-hidden="true"></span>
            TallerAbierto
        </a>
        <div class="cabecera-acciones">
            <span class="usuario"><?= e($usuario['nombre']) ?></span>
            <a class="boton secundario pequeno" href="/bocetos">Bocetos</a>
            <a class="boton secundario pequeno" href="/disenador">Diseñador</a>
            <a class="boton secundario pequeno" href="/plantillas">Plantillas</a>
            <a class="boton secundario pequeno" href="/conocimiento">Conocimiento</a>
            <a class="boton secundario pequeno" href="/razonar">Razonar</a>
            <a class="boton secundario pequeno" href="/diagnostico">Diagnóstico</a>
            <a class="boton secundario pequeno" href="/mis-disenos">Mis diseños</a>
            <form method="post" action="/salir" class="salir">
                <?= csrfCampo() ?>
                <button type="submit" class="boton secundario pequeno">Salir</button>
            </form>
        </div>
    </header>

    <main class="biblio-wrap">
        <div class="biblio-cab">
            <div>
                <p class="eyebrow">Mi taller · conocimiento</p>
                <h1>Biblioteca y asistente</h1>
                <p class="biblio-sub">Sube manuales, libros o apuntes. El asistente busca en tus documentos y en la base global, y te dice de qué página salió. Sin internet y sin tarjeta.</p>
            </div>
        </div>

        <div class="biblio-grid">
            <section class="biblio-panel">
                <div class="biblio-panel-cab">
                    <h2>Manuales y libros</h2>
                    <span class="biblio-count"><?= count($documentos) ?> documento<?= count($documentos) === 1 ? '' : 's' ?></span>
                </div>

                <form id="subir-form" class="subir-form">
                    <label for="archivo" class="subir-label">
                        <span class="subir-titulo">Subir PDF, TXT, MD o DOCX</span>
                        <span class="subir-pista">Máximo 20 MB. PDFs con texto seleccionable; los escaneados necesitan OCR.</span>
                    </label>
                    <input id="archivo" name="archivo" type="file" accept=".pdf,.txt,.md,.docx,application/pdf,text/plain" required>
                    <button type="submit" class="boton">Subir a la biblioteca</button>
                    <p id="subir-estado" class="biblio-estado" role="status"></p>
                </form>

                <div id="documentos" class="biblio-docs">
                    <?php if ($documentos === []): ?>
                        <p class="biblio-vacio">Todavía no hay manuales. Sube el primero para que el asistente pueda citarlo.</p>
                    <?php else: ?>
                        <?php foreach ($documentos as $doc): ?>
                            <article class="doc-item" data-id="<?= (int) $doc['id'] ?>">
                                <div class="doc-info">
                                    <strong><?= e((string) $doc['nombre']) ?></strong>
                                    <span><?= (int) $doc['paginas'] ?> pág. · <?= (int) $doc['fragmentos'] ?> fragmentos · <?= e($fmtBytes((int) $doc['bytes'])) ?></span>
                                </div>
                                <button type="button" class="doc-borrar" data-borrar="<?= (int) $doc['id'] ?>" aria-label="Borrar <?= e((string) $doc['nombre']) ?>">Borrar</button>
                            </article>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </section>

            <section class="biblio-panel">
                <div class="biblio-panel-cab">
                    <h2>Asistente local</h2>
                    <span class="biblio-count">Conocimiento local</span>
                </div>
                <p class="biblio-sub">Pregunta por un mueble, una técnica o medidas. Te daré una propuesta de trabajo con materiales, pasos y planos recomendados; las citas quedan como respaldo.</p>

                <form id="consulta-form" class="consulta-form">
                    <label for="pregunta" class="sr-only">Pregunta</label>
                    <textarea id="pregunta" name="pregunta" rows="3" maxlength="500" placeholder="Ej. ¿Cómo hago la unión de un entrepaño con minifix?" required></textarea>
                    <button type="submit" class="boton">Consultar biblioteca</button>
                </form>
                <p id="consulta-estado" class="biblio-estado" role="status"></p>
                <div id="resultados" class="resultados" aria-live="polite"></div>

                <div class="imagen-analisis">
                    <h3>Analizar una captura</h3>
                    <p class="biblio-sub">Sube una foto o captura de un plano, mueble o boceto. El navegador lee el texto de la imagen y el asistente busca medidas, referencias y propuestas en los libros.</p>
                    <label class="imagen-label" for="imagen-captura">Imagen (PNG, JPG o WebP)
                        <input id="imagen-captura" type="file" accept="image/png,image/jpeg,image/webp">
                    </label>
                    <div id="imagen-preview" class="imagen-preview" hidden>
                        <img id="imagen-preview-img" alt="Captura seleccionada">
                    </div>
                    <label class="imagen-pregunta" for="imagen-pregunta">Pregunta o intención (opcional)
                        <input id="imagen-pregunta" type="text" maxlength="500" placeholder="Ej. quiero una silla para niño con estas medidas">
                    </label>
                    <button type="button" id="analizar-imagen" class="boton">Analizar imagen</button>
                    <p id="imagen-estado" class="biblio-estado" role="status"></p>
                    <div id="imagen-resultado" class="imagen-resultado" aria-live="polite"></div>
                </div>
            </section>
        </div>
    </main>

    <footer class="pie">
        <p>TallerAbierto · conocimiento de carpintería</p>
        <p>Milímetros y pesos mexicanos · no indexar</p>
    </footer>

    <script src="/assets/tesseract/tesseract.min.js" defer></script>
    <script src="/assets/biblioteca.js?v=<?= e((string) config('version')) ?>" defer></script>
    <script src="/assets/imagen-asistente.js?v=<?= e((string) config('version')) ?>" defer></script>
</body>
</html>
