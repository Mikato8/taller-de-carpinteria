<?php
/** @var array<string,mixed>|null $plan */
/** @var int $id */
/** @var array{id:int,nombre:string}|null $usuario */
$definicion = $plan['definicion'] ?? null;
$json = $definicion !== null ? json_encode($definicion, JSON_UNESCAPED_UNICODE) : '';
?>
<!doctype html>
<html lang="es-MX">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="<?= e(\App\Core\Csrf::token()) ?>">
    <title><?= e((string) ($plan['nombre'] ?? 'Nuevo plano')) ?> — Editor — TallerAbierto</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/assets/estilos.css?v=<?= e((string) config('version')) ?>">
    <link rel="stylesheet" href="/assets/visor-imagen.css?v=<?= e((string) config('version')) ?>">
    <link rel="stylesheet" href="/assets/editor.css?v=<?= e((string) config('version')) ?>">
    <link rel="stylesheet" href="/assets/planos.css?v=<?= e((string) config('version')) ?>">
</head>
<body class="editor planos-editor-pagina"
      data-plan-id="<?= (int) $id ?>"
      data-plan-publico="<?= !empty($plan['publico']) ? '1' : '0' ?>"
      data-plan-clave="<?= e((string) ($plan['clave'] ?? '')) ?>">
    <header class="cabecera">
        <a class="marca" href="/"><span class="marca-icono" aria-hidden="true"></span>TallerAbierto</a>
        <div class="cabecera-acciones">
            <a class="boton secundario pequeno" href="/planes">Mis planos</a>
            <a class="boton secundario pequeno" href="/plantillas">Plantillas</a>
            <a class="boton secundario pequeno" href="/conocimiento">Conocimiento</a>
            <a class="boton secundario pequeno" href="/razonar">Razonar</a>
            <?php if ($plan !== null && !empty($plan['publico'])): ?>
                <a class="boton secundario pequeno" href="/plano?clave=<?= e((string) $plan['clave']) ?>" target="_blank" rel="noopener">Ver público</a>
            <?php endif; ?>
            <?php if ($usuario !== null): ?><span class="usuario"><?= e($usuario['nombre']) ?></span><?php endif; ?>
        </div>
    </header>

    <main class="planos-wrap">
        <div class="planos-cab">
            <div>
                <p class="eyebrow">Editor de planos</p>
                <h1><?= $plan !== null ? 'Editar plano' : 'Nuevo plano' ?></h1>
                <p class="planos-sub">Define parámetros, piezas con fórmulas y pasos. Usa el botón <strong>Probar</strong> para validar antes de guardar.</p>
            </div>
            <div class="planos-editor-acciones">
                <button type="button" class="boton secundario" id="probar">Probar medidas</button>
                <button type="button" class="boton" id="guardar">Guardar plano</button>
            </div>
        </div>
        <p id="editor-estado" class="editor-estado" role="status"></p>

        <textarea id="plan-data" hidden><?= e($json) ?></textarea>

        <div class="planos-editor-grid">
            <section class="planos-panel">
                <h2>Datos del plano</h2>
                <div class="planos-campos">
                    <label>Nombre<input id="nombre" type="text" maxlength="160" value="<?= e((string) ($plan['nombre'] ?? 'Banco 2×4')) ?>" required></label>
                    <label>Clave para URL<input id="clave" type="text" maxlength="80" value="<?= e((string) ($plan['clave'] ?? 'banco-2x4')) ?>" pattern="[a-z0-9-]+" required></label>
                    <label>Categoría<input id="categoria" type="text" maxlength="40" value="<?= e((string) ($plan['categoria'] ?? 'Taller')) ?>"></label>
                    <label class="ancho">Descripción<textarea id="descripcion" rows="2" maxlength="1000"><?= e((string) ($plan['descripcion'] ?? '')) ?></textarea></label>
                    <label class="ancho">Advertencia de seguridad<textarea id="advertencia" rows="2" maxlength="500" placeholder="Ej. revisa cortes en ángulo; no es un producto certificado"><?= e((string) ($definicion['advertencia'] ?? '')) ?></textarea></label>
                    <label class="check"><input id="publico" type="checkbox"<?= !empty($plan['publico']) ? ' checked' : '' ?>> Hacerlo público (cualquiera con el enlace puede verlo)</label>
                </div>

                <h2 class="con-boton">Parámetros <button type="button" class="boton secundario pequeno" id="add-param">+ Parámetro</button></h2>
                <p class="pista">Las medidas se manejan en milímetros. El valor por defecto debe estar entre mínimo y máximo.</p>
                <div class="tabla-scroll"><table class="planos-tabla" id="params-tabla">
                    <thead><tr><th>Clave</th><th>Etiqueta</th><th>Mín.</th><th>Máx.</th><th>Default</th><th>Paso</th><th></th></tr></thead>
                    <tbody id="params"></tbody>
                </table></div>

                <h2 class="con-boton">Piezas <button type="button" class="boton secundario pequeno" id="add-pieza">+ Pieza</button></h2>
                <p class="pista">Las fórmulas pueden usar los parámetros: <code>ancho - 180</code>, <code>alto - 18</code>, <code>2 * (ancho + fondo)</code>. La cantidad también acepta fórmula.</p>
                <div class="tabla-scroll"><table class="planos-tabla" id="piezas-tabla">
                    <thead><tr><th>Etiqueta</th><th>Cantidad</th><th>Largo</th><th>Ancho</th><th>Espesor</th><th>Cantos</th><th>Material</th><th></th></tr></thead>
                    <tbody id="piezas"></tbody>
                </table></div>

                <h2 class="con-boton">Pasos de armado <button type="button" class="boton secundario pequeno" id="add-paso">+ Paso</button></h2>
                <div id="pasos"></div>
                <button type="button" class="boton secundario pequeno" id="guardar-abajo">Guardar plano</button>
            </section>

            <section class="visor-seccion visor-seccion-ancha">
                <div class="seccion-cab">
                    <h3>Vista 3D de piezas</h3>
                    <div class="visor-botones">
                        <button type="button" class="chip-boton activo" id="v3d-armado">Despiece</button>
                        <button type="button" class="chip-boton" id="v3d-explotado">Explotado</button>
                        <button type="button" class="chip-boton" id="v3d-frente">Frente</button>
                        <button type="button" class="chip-boton" id="v3d-captura">Imagen</button>
                    </div>
                </div>
                <div id="visor3d" class="visor3d" aria-label="Vista 3D del despiece">
                    <p id="visor3d-placeholder" class="visor-placeholder">Calculando vista 3D…</p>
                </div>
                <p class="pista">Pasa el cursor o toca una pieza para ver su nombre y medidas. Es un despiece, no el mueble ensamblado.</p>
            </section>

            <section class="planos-panel planos-preview">
                <div class="planos-preview-cab">
                    <h2>Vista previa</h2>
                    <button type="button" class="boton secundario pequeno" id="pdf" hidden>PDF</button>
                </div>
                <div id="preview-params" class="preview-params"></div>
                <p id="preview-estado" class="editor-estado" role="status">Pulsa «Probar medidas» para ver el despiece.</p>
                <div id="preview-kpis" class="preview-kpis"></div>
                <div id="preview-alzado" class="preview-alzado"></div>
                <div id="preview-paneles"></div>
                <div id="preview-corte"></div>
                <div id="preview-costos"></div>
            </section>
        </div>
    </main>

    <footer class="pie">
        <p>TallerAbierto · editor de planos · fórmulas seguras</p>
        <p>Verifica siempre medidas y seguridad en el taller.</p>
    </footer>

    <script src="/assets/visor-imagen.js?v=<?= e((string) config('version')) ?>" defer></script>
    <script src="/assets/planos-editor.js?v=<?= e((string) config('version')) ?>" defer></script>
</body>
</html>
