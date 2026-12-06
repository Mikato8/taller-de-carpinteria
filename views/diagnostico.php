<?php
/** @var array{id:int,nombre:string,correo:string,rol:string} $usuario */
/** @var array<string,array> $materiales */
/** @var array<string,string> $acabados */
?>
<!doctype html>
<html lang="es-MX">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="<?= e(\App\Core\Csrf::token()) ?>">
    <title>Diagnóstico de proyecto — TallerAbierto</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/assets/estilos.css?v=<?= e((string) config('version')) ?>">
    <link rel="stylesheet" href="/assets/editor.css?v=<?= e((string) config('version')) ?>">
    <link rel="stylesheet" href="/assets/diagnostico.css?v=<?= e((string) config('version')) ?>">
</head>
<body class="editor diag-pagina">
    <header class="cabecera">
        <a class="marca" href="/">
            <span class="marca-icono" aria-hidden="true"></span>
            TallerAbierto
        </a>
        <div class="cabecera-acciones">
            <span class="usuario"><?= e($usuario['nombre']) ?></span>
            <a class="boton secundario pequeno" href="/plantillas">Plantillas</a>
            <a class="boton secundario pequeno" href="/biblioteca">Biblioteca</a>
            <a class="boton secundario pequeno" href="/bocetos">Bocetos</a>
            <a class="boton secundario pequeno" href="/disenador">Diseñador</a>
            <a class="boton secundario pequeno" href="/mis-disenos">Mis diseños</a>
            <form method="post" action="/salir" class="salir">
                <?= csrfCampo() ?>
                <button type="submit" class="boton secundario pequeno">Salir</button>
            </form>
        </div>
    </header>

    <main class="diag-wrap">
        <div class="diag-cab">
            <div>
                <p class="eyebrow">Mi taller · criterio antes de cortar</p>
                <h1>Diagnóstico de proyecto</h1>
                <p class="diag-sub">Describe la idea y lo que sabes del espacio. El sistema la cruza con los libros indexados, el catálogo y reglas de taller; te devuelve riesgos, preguntas, checklist y fuentes con página.</p>
            </div>
        </div>

        <div class="diag-grid">
            <section class="diag-panel">
                <h2>Cuéntame el proyecto</h2>
                <form id="diag-form" class="diag-form">
                    <label for="idea">Idea o problema <span class="pista">(mín. 10 caracteres)</span>
                        <textarea id="idea" name="idea" rows="5" maxlength="2000" required placeholder="Ej. Quiero un librero de 2 m de alto y 30 cm de fondo para la sala, con entrepaños para libros pesados. La pared es de tablaroca."></textarea>
                    </label>

                    <div class="diag-fila">
                        <label>Tipo
                            <select id="tipo" name="tipo">
                                <option value="otro">Proyecto a medida</option>
                                <option value="closet">Clóset</option>
                                <option value="librero">Librero</option>
                                <option value="escritorio">Escritorio</option>
                            </select>
                        </label>
                        <label>Material
                            <select id="material" name="material">
                                <option value="">Sin definir</option>
                                <?php foreach ($materiales as $sku => $m): ?>
                                    <option value="<?= e((string) $sku) ?>"><?= e((string) $m['nombre']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label>Acabado
                            <select id="acabado" name="acabado">
                                <option value="">Sin definir</option>
                                <?php foreach ($acabados as $clave => $nombre): ?>
                                    <option value="<?= e((string) $clave) ?>"><?= e((string) $nombre) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                    </div>

                    <div class="diag-fila diag-medidas">
                        <label>Ancho (mm) <input id="ancho_mm" type="number" min="1" max="20000" inputmode="numeric" placeholder="1800"></label>
                        <label>Alto (mm) <input id="alto_mm" type="number" min="1" max="20000" inputmode="numeric" placeholder="2200"></label>
                        <label>Fondo (mm) <input id="fondo_mm" type="number" min="1" max="20000" inputmode="numeric" placeholder="600"></label>
                    </div>

                    <label class="diag-check">
                        <input id="infantil" type="checkbox" name="infantil">
                        Es para un cuarto infantil
                    </label>

                    <button type="submit" class="boton ancho">Diagnosticar proyecto</button>
                    <p id="diag-estado" class="diag-estado" role="status"></p>
                </form>
            </section>

            <section id="diag-panel-resultado" class="diag-panel diag-resultado" hidden>
                <div class="diag-resultado-cab">
                    <h2>Resultado</h2>
                    <button type="button" class="boton secundario pequeno" id="diag-nuevo">Nuevo diagnóstico</button>
                </div>

                <div id="diag-entendido" class="diag-entendido"></div>
                <div id="diag-preguntas"></div>
                <div id="diag-riesgos"></div>
                <div id="diag-categorias"></div>
                <div id="diag-general"></div>
                <div id="diag-checklist"></div>
                <div id="diag-fuentes"></div>

                <div class="diag-feedback" id="diag-feedback" hidden>
                    <p>¿Este diagnóstico te sirvió?</p>
                    <div class="diag-feedback-botones">
                        <button type="button" class="boton secundario pequeno" id="diag-util">Sí, útil</button>
                        <button type="button" class="boton secundario pequeno" id="diag-no-util">No / corregir</button>
                    </div>
                    <p id="diag-feedback-estado" class="diag-estado"></p>
                </div>
            </section>
        </div>
    </main>

    <footer class="pie">
        <p>TallerAbierto · Fase 3 · diagnóstico local</p>
        <p>Evidencia de libros y reglas; no sustituye un cálculo estructural ni certifica normas. Libros indexados como referencia interna: revisa su licencia antes de compartir · no indexar</p>
    </footer>

    <script src="/assets/diagnostico.js?v=<?= e((string) config('version')) ?>" defer></script>
</body>
</html>
