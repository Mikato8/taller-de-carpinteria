<?php
/** @var array{id:int,nombre:string}|null $usuario */
?>
<!doctype html>
<html lang="es-MX">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="<?= e(\App\Core\Csrf::token()) ?>">
    <title>Diseñar con razonamiento — TallerAbierto</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/assets/estilos.css?v=<?= e((string) config('version')) ?>">
    <link rel="stylesheet" href="/assets/editor.css?v=<?= e((string) config('version')) ?>">
    <link rel="stylesheet" href="/assets/razonar.css?v=<?= e((string) config('version')) ?>">
</head>
<body class="editor razonar-pagina">
    <header class="cabecera">
        <a class="marca" href="/"><span class="marca-icono" aria-hidden="true"></span>TallerAbierto</a>
        <div class="cabecera-acciones">
            <a class="boton secundario pequeno" href="/plantillas">Planos</a>
            <a class="boton secundario pequeno" href="/conocimiento">Conocimiento</a>
            <a class="boton secundario pequeno" href="/ollama">Ollama local</a>
            <?php if (($usuario['rol'] ?? '') === 'admin'): ?><a class="boton secundario pequeno" href="/ia/proveedores">IA gratis</a><?php endif; ?>
            <a class="boton secundario pequeno" href="/biblioteca">Asistente</a>
            <?php if ($usuario !== null): ?><span class="usuario"><?= e($usuario['nombre']) ?></span><?php else: ?><a class="boton secundario pequeno" href="/entrar?volver=/razonar">Entrar</a><?php endif; ?>
        </div>
    </header>

    <main class="razonar-wrap">
        <div class="razonar-cab">
            <p class="eyebrow">Diseño por razonamiento</p>
            <h1>Describe lo que necesitas.<br><em>La IA lo descompone y lo crea.</em></h1>
            <p class="razonar-sub">No busca una plantilla: interpreta el uso, el espacio y las personas; propone componentes, calcula medidas y genera un plano nuevo que puedes editar.</p>
        </div>

        <form id="razonar-form" class="razonar-form">
            <label for="peticion">¿Qué quieres crear?</label>
            <textarea id="peticion" rows="3" maxlength="800" placeholder="Ej. Quiero una cocina lineal para una pared de 2.4 m, con alacenas y cubierta. O un juguete para un niño de 3 años." required></textarea>
            <div class="razonar-adjunto">
                <label for="razonar-imagen" class="razonar-adjunto-label">Adjuntar captura, plano o foto (opcional)
                    <input id="razonar-imagen" type="file" accept="image/png,image/jpeg,image/webp">
                </label>
                <span class="razonar-adjunto-pista">PNG, JPG o WebP. Si la captura tiene medidas o texto, lo leo para razonar.</span>
                <div id="razonar-preview" class="razonar-preview" hidden><img id="razonar-preview-img" alt="Captura adjunta"></div>
                <p id="razonar-ocr-estado" class="razonar-estado" role="status"></p>
            </div>
            <div class="razonar-acciones">
                <button type="submit" class="boton">Razonar y proponer</button>
                <span>La propuesta es una base editable, no una verdad absoluta.</span>
            </div>
        </form>

        <div class="razonar-ejemplos">
            <button type="button" class="ejemplo" data-texto="Quiero una cocina lineal para una pared de 2.4 m, con alacenas y cubierta">Cocina lineal 2.4 m</button>
            <button type="button" class="ejemplo" data-texto="Un juguete de madera para un niño de 3 años">Juguete para 3 años</button>
            <button type="button" class="ejemplo" data-texto="Una mesa de comedor para seis personas, de 1.8 m de ancho">Mesa para seis</button>
            <button type="button" class="ejemplo" data-texto="Un ropero de 1.2 m de ancho para un dormitorio pequeño">Ropero 1.2 m</button>
        </div>

        <p id="razonar-estado" class="razonar-estado" role="status"></p>
        <div id="razonar-resultado" class="razonar-resultado" aria-live="polite"></div>
    </main>

    <footer class="pie">
        <p>TallerAbierto · razonamiento de diseño · milímetros y MXN</p>
        <p>Verifica medidas, estabilidad y seguridad antes de fabricar.</p>
    </footer>

    <script src="/assets/tesseract/tesseract.min.js" defer></script>
    <script src="/assets/razonar.js?v=<?= e((string) config('version')) ?>" defer></script>
</body>
</html>
