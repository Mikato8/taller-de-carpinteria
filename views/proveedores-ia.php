<?php
/** @var array{id:int,nombre:string}|null $usuario */
/** @var list<array<string,mixed>> $proveedores */
/** @var array<string,array<string,string>> $catalogo */
?>
<!doctype html>
<html lang="es-MX">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="<?= e(\App\Core\Csrf::token()) ?>">
    <title>IA gratis por API key — TallerAbierto</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/assets/estilos.css?v=<?= e((string) config('version')) ?>">
    <link rel="stylesheet" href="/assets/editor.css?v=<?= e((string) config('version')) ?>">
    <link rel="stylesheet" href="/assets/razonar.css?v=<?= e((string) config('version')) ?>">
    <link rel="stylesheet" href="/assets/proveedores-ia.css?v=<?= e((string) config('version')) ?>">
</head>
<body class="editor razonar-pagina">
    <header class="cabecera">
        <a class="marca" href="/"><span class="marca-icono" aria-hidden="true"></span>TallerAbierto</a>
        <div class="cabecera-acciones">
            <a class="boton secundario pequeno" href="/razonar">Razonar</a>
            <a class="boton secundario pequeno" href="/ollama">Ollama local</a>
            <a class="boton secundario pequeno" href="/conocimiento">Conocimiento</a>
            <span class="usuario"><?= e($usuario['nombre']) ?></span>
        </div>
    </header>

    <main class="razonar-wrap">
        <div class="razonar-cab">
            <p class="eyebrow">Refuerzo de razonamiento</p>
            <h1>IA gratis<br><em>por API key.</em></h1>
            <p class="razonar-sub">Conecta un proveedor con nivel gratuito para que revise el razonamiento del taller: supuestos, riesgos y comprobaciones. La aplicación sigue calculando y validando medidas; el proveedor externo no las cambia.</p>
        </div>

        <section class="razonar-caja">
            <h2>Agregar proveedor</h2>
            <form id="proveedor-form" class="proveedor-form">
                <label for="proveedor">Proveedor</label>
                <select id="proveedor" required>
                    <?php foreach ($catalogo as $clave => $p): ?>
                        <option value="<?= e($clave) ?>" data-modelo="<?= e($p['modelo']) ?>" data-nota="<?= e($p['nota']) ?>"><?= e($p['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>

                <label for="etiqueta">Nombre para identificarlo</label>
                <input id="etiqueta" type="text" maxlength="120" placeholder="Ej. Gemini gratis de Armando">

                <label for="modelo">Modelo</label>
                <input id="modelo" type="text" maxlength="120" value="<?= e($catalogo['gemini']['modelo']) ?>" required>
                <p class="proveedor-ayuda" id="proveedor-ayuda"><?= e($catalogo['gemini']['nota']) ?></p>

                <div id="base-url-grupo" hidden>
                    <label for="base_url">Base URL del proveedor</label>
                    <input id="base_url" type="url" placeholder="https://api.ejemplo.com/v1">
                    <p class="proveedor-ayuda">Debe ser HTTPS y compatible con OpenAI: se llamará a <code>/chat/completions</code>.</p>
                </div>

                <label for="api_key">API key</label>
                <input id="api_key" type="password" autocomplete="off" spellcheck="false" placeholder="Pega aquí la clave gratuita">
                <p class="proveedor-ayuda">Se guarda cifrada en el servidor. Nunca se muestra completa. Si el proveedor gratuito no pide clave, déjala vacía.</p>

                <label class="proveedor-check"><input id="activo" type="checkbox" checked> Usar este proveedor para reforzar el razonamiento</label>

                <div class="razonar-botones">
                    <button type="submit" class="boton">Guardar proveedor</button>
                    <span id="proveedor-estado" class="proveedor-estado" role="status"></span>
                </div>
            </form>
            <div class="proveedor-links">
                <?php foreach ($catalogo as $clave => $p): ?>
                    <a href="<?= e($p['clave']) ?>" target="_blank" rel="noopener">Obtener clave de <?= e($p['nombre']) ?></a>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="razonar-caja">
            <h2>Proveedores guardados</h2>
            <?php if ($proveedores === []): ?>
                <p class="razonar-sub">Todavía no hay proveedores. Agrega una API key gratuita arriba.</p>
            <?php else: ?>
                <div class="proveedor-lista">
                    <?php foreach ($proveedores as $p): ?>
                        <article class="proveedor-item<?= $p['activo'] ? ' activo' : '' ?>" data-id="<?= (int) $p['id'] ?>">
                            <div class="proveedor-item-cab">
                                <b><?= e($p['nombre']) ?><?= $p['activo'] ? ' · activo' : '' ?></b>
                                <span><?= e($p['etiqueta']) ?></span>
                            </div>
                            <p class="proveedor-meta"><?= e($p['modelo']) ?><?= !empty($p['base_url']) ? ' · ' . e($p['base_url']) : '' ?> · clave <?= e($p['clave_mascarada']) ?></p>
                            <div class="proveedor-acciones">
                                <button type="button" class="chip-boton" data-probar>Probar</button>
                                <?php if (!$p['activo']): ?><button type="button" class="chip-boton" data-activar>Activar</button><?php endif; ?>
                                <button type="button" class="chip-boton" data-eliminar>Eliminar</button>
                            </div>
                            <p class="proveedor-resultado" role="status"></p>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <section class="razonar-caja">
            <h2>Lista de APIs gratuitas</h2>
            <p class="razonar-sub">Las listas <a href="https://github.com/mnfst/awesome-free-llm-apis" target="_blank" rel="noopener">awesome-free-llm-apis</a> y <a href="https://github.com/OuterSpacee/free-ai-apis" target="_blank" rel="noopener">free-ai-apis</a> son directorios de proveedores, no una API. Con el conector <b>Personalizado</b> puedes usar cualquiera compatible con OpenAI.</p>
            <table class="razonar-tabla">
                <thead><tr><th>Proveedor</th><th>Base URL</th><th>Nota</th></tr></thead>
                <tbody>
                    <tr><td>LLM7.io</td><td>https://api.llm7.io/v1</td><td>Sin clave para modelos gratuitos</td></tr>
                    <tr><td>OVHcloud AI Endpoints</td><td>https://oai.endpoints.kepler.ai.cloud.ovh.net/v1</td><td>Nivel anónimo, 2 RPM</td></tr>
                    <tr><td>NVIDIA NIM</td><td>https://integrate.api.nvidia.com/v1</td><td>Preset incluido; modelos limitados o saturados</td></tr>
                    <tr><td>Cohere</td><td>https://api.cohere.ai/compatibility/v1</td><td>Preset incluido; Trial 1,000 llamadas/mes</td></tr>
                    <tr><td>Groq</td><td>https://api.groq.com/openai/v1</td><td>Nivel gratuito</td></tr>
                </tbody>
            </table>
            <p class="razonar-aviso">Revisa límites, privacidad y condiciones de cada proveedor. No todos son permanentes ni aptos para datos privados.</p>
        </section>

        <section class="razonar-caja razonar-aprendizaje">
            <h2>Antes de pegar una clave</h2>
            <ul class="razonar-pasos">
                <li>Usa una clave de <b>nivel gratuito</b>; revisa límites y condiciones del proveedor.</li>
                <li>La clave se cifra en la base de datos y no se devuelve al navegador.</li>
                <li>El proveedor recibe un resumen del plan, no tus libros ni archivos.</li>
                <li>Si el proveedor falla o no hay cuota, el razonador local sigue funcionando.</li>
                <li>No pegues claves en capturas, mensajes ni repositorios.</li>
            </ul>
        </section>
    </main>

    <footer class="pie">
        <p>TallerAbierto · proveedores gratis · claves cifradas</p>
        <p>El cálculo y la validación son deterministas.</p>
    </footer>

    <script src="/assets/proveedores-ia.js?v=<?= e((string) config('version')) ?>" defer></script>
</body>
</html>
