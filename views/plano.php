<?php
/** @var array<string,mixed> $plan */
/** @var bool $puedeEditar */
/** @var array{id:int,nombre:string}|null $usuario */
$json = json_encode($plan['definicion'], JSON_UNESCAPED_UNICODE);
?>
<!doctype html>
<html lang="es-MX">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="<?= $plan['publico'] ? 'index, follow' : 'noindex, nofollow' ?>">
    <title><?= e((string) $plan['nombre']) ?> — Plano — TallerAbierto</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/assets/estilos.css?v=<?= e((string) config('version')) ?>">
    <link rel="stylesheet" href="/assets/visor-imagen.css?v=<?= e((string) config('version')) ?>">
    <link rel="stylesheet" href="/assets/editor.css?v=<?= e((string) config('version')) ?>">
    <link rel="stylesheet" href="/assets/planos.css?v=<?= e((string) config('version')) ?>">
</head>
<body class="editor plano-publico-pagina" data-nombre="<?= e((string) $plan['nombre']) ?>" data-clave="<?= e((string) $plan['clave']) ?>">
    <header class="cabecera">
        <a class="marca" href="/"><span class="marca-icono" aria-hidden="true"></span>TallerAbierto</a>
        <div class="cabecera-acciones">
            <a class="boton secundario pequeno" href="/plantillas">Plantillas</a>
            <a class="boton secundario pequeno" href="/planes">Mis planos</a>
            <?php if ($puedeEditar): ?><a class="boton pequeno" href="/planes/editor?id=<?= (int) $plan['id'] ?>">Editar</a><?php endif; ?>
            <?php if ($usuario !== null): ?><span class="usuario"><?= e($usuario['nombre']) ?></span><?php endif; ?>
        </div>
    </header>

    <main class="planos-wrap">
        <div class="planos-cab">
            <div>
                <p class="eyebrow"><?= e((string) $plan['categoria']) ?> · plano paramétrico<?= $plan['publico'] ? '' : ' · privado' ?></p>
                <h1><?= e((string) $plan['nombre']) ?></h1>
                <p class="planos-sub"><?= e((string) $plan['descripcion']) ?></p>
            </div>
            <div class="planos-medidas" id="sliders"></div>
        </div>

        <?php if (!empty($plan['definicion']['advertencia'])): ?>
            <p class="plantilla-aviso"><?= e((string) $plan['definicion']['advertencia']) ?></p>
        <?php endif; ?>

        <textarea id="plan-data" hidden><?= e((string) $json) ?></textarea>

        <div class="plano-publico-grid">
            <section class="planos-panel planos-preview">
                <div class="planos-preview-cab">
                    <h2>Resultado</h2>
                    <div>
                        <button type="button" class="boton secundario pequeno" id="pdf">PDF</button>
                    </div>
                </div>
                <p id="preview-estado" class="editor-estado" role="status">Calculando…</p>
                <div id="preview-kpis" class="preview-kpis"></div>
                <div id="preview-alzado" class="preview-alzado"></div>
                <div class="visor-seccion">
                    <div class="seccion-cab">
                        <h3>Vista 3D de piezas</h3>
                        <div class="visor-botones">
                            <button type="button" class="chip-boton activo" id="v3d-armado">Despiece</button>
                            <button type="button" class="chip-boton" id="v3d-explotado">Explotado</button>
                            <button type="button" class="chip-boton" id="v3d-frente">Frente</button>
                            <button type="button" class="chip-boton" id="v3d-captura">Imagen</button>
                        </div>
                    </div>
                    <div id="visor3d" class="visor3d" aria-label="Vista 3D del despiece"></div>
                    <p class="pista">Pasa el cursor o toca una pieza para ver su nombre y medidas. Es un despiece, no el mueble ensamblado.</p>
                </div>
                <div id="preview-paneles"></div>
                <div id="preview-corte"></div>
                <div id="preview-costos"></div>
            </section>

            <section class="planos-panel">
                <h2>Pasos de armado</h2>
                <ol id="pasos-lista" class="plano-pasos"></ol>
                <p class="pista">Este plano es una referencia; verifica medidas y seguridad en obra.</p>
            </section>
        </div>
    </main>

    <footer class="pie">
        <p>TallerAbierto · plano paramétrico · milímetros y MXN</p>
        <p>Los cálculos son estimaciones; confirma materiales y cortes.</p>
    </footer>

    <script src="/assets/visor-imagen.js?v=<?= e((string) config('version')) ?>" defer></script>
    <script src="/assets/plano-publico.js?v=<?= e((string) config('version')) ?>" defer></script>
</body>
</html>
