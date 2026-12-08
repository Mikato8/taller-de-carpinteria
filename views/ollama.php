<?php
/** @var array{id:int,nombre:string}|null $usuario */
?>
<!doctype html>
<html lang="es-MX">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Ollama local — TallerAbierto</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/assets/estilos.css?v=<?= e((string) config('version')) ?>">
    <link rel="stylesheet" href="/assets/editor.css?v=<?= e((string) config('version')) ?>">
    <link rel="stylesheet" href="/assets/razonar.css?v=<?= e((string) config('version')) ?>">
</head>
<body class="editor razonar-pagina">
    <header class="cabecera">
        <a class="marca" href="/"><span class="marca-icono" aria-hidden="true"></span>TallerAbierto</a>
        <div class="cabecera-acciones">
            <a class="boton secundario pequeno" href="/razonar">Razonar</a>
            <?php if (($usuario['rol'] ?? '') === 'admin'): ?><a class="boton secundario pequeno" href="/ia/proveedores">IA gratis</a><?php endif; ?>
            <a class="boton secundario pequeno" href="/conocimiento">Conocimiento</a>
            <?php if ($usuario !== null): ?><span class="usuario"><?= e($usuario['nombre']) ?></span><?php else: ?><a class="boton secundario pequeno" href="/entrar?volver=/ollama">Entrar</a><?php endif; ?>
        </div>
    </header>

    <main class="razonar-wrap">
        <div class="razonar-cab">
            <p class="eyebrow">Modelo local opcional</p>
            <h1>Conecta Ollama.<br><em>Explica mejor, sin cambiar medidas.</em></h1>
            <p class="razonar-sub">TallerAbierto razona y valida de forma determinista. Ollama solo añade una explicación de taller después del cálculo. Si no lo instalas, todo sigue funcionando.</p>
        </div>

        <section class="razonar-caja">
            <h2>Qué hace el modelo local</h2>
            <ul class="razonar-pasos">
                <li><b>Explica</b> el plan ya calculado.</li>
                <li><b>Señala riesgos prácticos</b> de corte, ensamble o estabilidad.</li>
                <li><b>Propone comprobaciones</b> antes de fabricar.</li>
                <li><b>No cambia</b> medidas, piezas, costos ni pasos.</li>
            </ul>
        </section>

        <section class="razonar-caja">
            <h2>Instalación rápida</h2>
            <p class="razonar-sub">Requisitos: PHP 8.3, base de datos y 4–8 GB de RAM.</p>
            <h3>1. Instala Ollama</h3>
            <pre class="ollama-code"><code># macOS
brew install ollama
brew services start ollama

# Linux
curl -fsSL https://ollama.com/install.sh | sh</code></pre>
            <h3>2. Descarga un modelo</h3>
            <pre class="ollama-code"><code>ollama pull qwen2.5:0.5b   # 397 MB, rápido
# o
ollama pull llama3.2:3b    # ~2 GB, mejor redacción</code></pre>
            <h3>3. Configura TallerAbierto</h3>
            <pre class="ollama-code"><code>LOCAL_LLM_URL=http://127.0.0.1:11434/v1
LOCAL_LLM_MODEL=qwen2.5:0.5b
LOCAL_LLM_TIMEOUT=20</code></pre>
            <p class="razonar-sub">Añádelo a tu <code>.env.local</code> o ejecuta el script descargable.</p>
            <div class="razonar-botones">
                <a class="boton" href="/descargas/tallerabierto-ollama.zip" download>Descargar kit .zip</a>
                <a class="boton secundario" href="/descargas/setup-ollama.sh" download>Descargar script</a>
                <a class="boton secundario" href="/descargas/tallerabierto-codigo.zip" download>Descargar código fuente</a>
                <a class="boton secundario" href="https://github.com/Mikato8/taller-de-carpinteria" target="_blank" rel="noopener">Ver repositorio en GitHub</a>
            </div>
        </section>

        <section class="razonar-caja">
            <h2>Modelos recomendados</h2>
            <table class="razonar-tabla">
                <thead><tr><th>Modelo</th><th>Tamaño</th><th>Uso</th></tr></thead>
                <tbody>
                    <tr><td>qwen2.5:0.5b</td><td>397 MB</td><td>Pruebas rápidas y equipos con 8 GB</td></tr>
                    <tr><td>llama3.2:3b</td><td>~2 GB</td><td>Mejor explicación, 8 GB recomendado</td></tr>
                </tbody>
            </table>
        </section>

        <section class="razonar-caja razonar-aprendizaje">
            <h2>Producción</h2>
            <p class="razonar-sub">El repositorio ya es público. También puedes descargar el paquete de código y el kit de Ollama desde esta página. Hostinger no puede alcanzar el <code>127.0.0.1</code> de tu computadora. Para usar el modelo en la web pública necesitas un endpoint alcanzable (VPS, servidor propio o túnel seguro) y configurar <code>LOCAL_LLM_URL</code> en <code>.env.produccion</code>.</p>
            <p class="razonar-aviso">No expongas Ollama directamente a internet sin autenticación ni proxy.</p>
        </section>

        <section class="razonar-caja">
            <h2>Clonar el repositorio</h2>
            <pre class="ollama-code"><code>git clone https://github.com/Mikato8/taller-de-carpinteria.git
cd taller-de-carpinteria
composer install
cp .env.example .env.local
# edita DATABASE_URL y las variables LOCAL_LLM_*
php -S 127.0.0.1:8080 -t public public/router.php</code></pre>
            <p class="razonar-sub">El repositorio es público; el código también está disponible como ZIP en esta página.</p>
        </section>

        <section class="razonar-caja">
            <h2>Licencia</h2>
            <p class="razonar-sub">El código de TallerAbierto es <b>MIT</b>. Los planos, libros y componentes de terceros conservan sus licencias originales. Consulta el aviso completo en el repositorio.</p>
            <div class="razonar-botones">
                <a class="boton secundario" href="https://github.com/Mikato8/taller-de-carpinteria/blob/main/LICENSE" target="_blank" rel="noopener">Ver licencia MIT</a>
                <a class="boton secundario" href="https://github.com/Mikato8/taller-de-carpinteria/blob/main/NOTICE.md" target="_blank" rel="noopener">Aviso de terceros</a>
            </div>
        </section>

        <section class="razonar-caja">
            <h2>Verifica que funciona</h2>
            <pre class="ollama-code"><code>curl http://127.0.0.1:11434/api/tags</code></pre>
            <p class="razonar-sub">Luego abre <a href="/razonar">/razonar</a>, haz una petición y busca “Explicación del modelo local”.</p>
        </section>
    </main>

    <footer class="pie">
        <p>TallerAbierto · guía Ollama · modelo local opcional</p>
        <p>El razonamiento y la validación son deterministas.</p>
    </footer>
</body>
</html>
