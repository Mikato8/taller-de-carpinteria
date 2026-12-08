<?php
/** @var array<string,mixed> $definicion */
/** @var string $clave */
/** @var array{id:int,nombre:string}|null $usuario */
/** @var array<string,array> $materiales */
/** @var array<string,string> $acabados */
$dim = $definicion['dimensiones'];
?>
<!doctype html>
<html lang="es-MX">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="<?= e(\App\Core\Csrf::token()) ?>">
    <title><?= e((string) $definicion['nombre']) ?> — Plantilla — TallerAbierto</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/assets/estilos.css?v=<?= e((string) config('version')) ?>">
    <link rel="stylesheet" href="/assets/visor-imagen.css?v=<?= e((string) config('version')) ?>">
    <link rel="stylesheet" href="/assets/editor.css?v=<?= e((string) config('version')) ?>">
    <link rel="stylesheet" href="/assets/plantilla.css?v=<?= e((string) config('version')) ?>">
</head>
<body class="editor plantilla-pagina"
      data-clave="<?= e($clave) ?>"
      data-ancho="<?= (int) $dim['ancho_mm'] ?>"
      data-alto="<?= (int) $dim['alto_mm'] ?>"
      data-fondo="<?= (int) $dim['fondo_mm'] ?>"
      data-nombre="<?= e((string) $definicion['nombre']) ?>">
    <header class="cabecera">
        <a class="marca" href="/">
            <span class="marca-icono" aria-hidden="true"></span>
            TallerAbierto
        </a>
        <div class="cabecera-acciones">
            <a class="boton secundario pequeno" href="/plantillas">Plantillas</a>
            <a class="boton secundario pequeno" href="/disenador">Diseñador</a>
            <?php if ($usuario !== null): ?><span class="usuario"><?= e($usuario['nombre']) ?></span><?php endif; ?>
        </div>
    </header>

    <main class="plantilla-wrap">
        <div class="plantilla-cab">
            <div>
                <p class="eyebrow"><?= e((string) $definicion['fuente']) ?><?= (int) $definicion['pagina_fuente'] > 0 ? ' · p. ' . (int) $definicion['pagina_fuente'] : '' ?></p>
                <h1><?= e((string) $definicion['nombre']) ?></h1>
                <p class="plantilla-sub"><?= e((string) $definicion['descripcion']) ?></p>
                <p class="plantilla-meta">
                    <span><?= e((string) ($definicion['categoria'] ?? 'Plano')) ?></span>
                    <span><?= e((string) ($definicion['dificultad'] ?? 'Sin nivel')) ?></span>
                    <span>Plan completo</span>
                </p>
            </div>
            <?php if (!empty($definicion['url'])): ?>
                <p class="plantilla-origen"><a href="<?= e((string) $definicion['url']) ?>" target="_blank" rel="noopener">Ver plan original en Ana White</a></p>
            <?php endif; ?>
            <div class="plantilla-medidas">
                <span><?= (int) $dim['ancho_mm'] ?> mm ancho</span>
                <span><?= (int) $dim['alto_mm'] ?> mm alto</span>
                <span><?= (int) $dim['fondo_mm'] ?> mm fondo</span>
            </div>
        </div>

        <?php if (!empty($definicion['advertencia'])): ?>
            <p class="plantilla-aviso"><?= e((string) $definicion['advertencia']) ?></p>
        <?php endif; ?>

        <div class="plantilla-grid">
            <section class="plantilla-panel">
                <h2>Material y costos</h2>
                <form id="plantilla-form" class="plantilla-form">
                    <label>Material del cuerpo
                        <select id="material">
                            <?php foreach ($materiales as $sku => $m): ?>
                                <option value="<?= e((string) $sku) ?>"<?= $sku === 'pino-20-macizo' ? ' selected' : '' ?>><?= e((string) $m['nombre']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label>Acabado
                        <select id="acabado">
                            <?php foreach ($acabados as $claveAcabado => $nombre): ?>
                                <option value="<?= e((string) $claveAcabado) ?>"><?= e($nombre) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label>Margen sobre precio (%)
                        <input id="margen" type="number" min="0" max="90" step="1" value="35">
                    </label>
                    <button type="submit" class="boton ancho">Calcular plantilla</button>
                    <p id="plantilla-estado" class="plantilla-estado" role="status"></p>
                </form>

                <div class="plantilla-piezas">
                    <h3>Piezas del manual</h3>
                    <table>
                        <thead><tr><th>Pieza</th><th>Cant.</th><th>L × A × E (mm)</th></tr></thead>
                        <tbody>
                        <?php foreach ($definicion['piezas'] as $pieza): ?>
                            <tr>
                                <td><?= e((string) $pieza['etiqueta']) ?></td>
                                <td><?= (int) $pieza['cantidad'] ?></td>
                                <td><?= (int) $pieza['largo_mm'] ?> × <?= (int) $pieza['ancho_mm'] ?> × <?= (int) $pieza['espesor_mm'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                    <p class="pista">Fuente: <?= e((string) $definicion['fuente']) ?><?= (int) $definicion['pagina_fuente'] > 0 ? ', página ' . (int) $definicion['pagina_fuente'] : '' ?>. Verifica medidas y uniones en el plan original.</p>
                </div>
            </section>

            <section id="plantilla-resultado" class="plantilla-panel" hidden>
                <div class="plantilla-resultado-cab">
                    <h2>Resultado</h2>
                    <button type="button" class="boton secundario pequeno" id="pdf">Descargar PDF</button>
                </div>
                <div id="kpis" class="plantilla-kpis"></div>
                <div id="alzado" class="plantilla-alzado"></div>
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
                    <p class="pista" id="visor-pista">Pasa el cursor o toca una pieza para ver su nombre y medidas.</p>
                </div>
                <div id="paneles"></div>
                <div id="corte"></div>
                <div id="costos"></div>
                <p class="plantilla-nota">La merma se calcula sobre tablero de 2440 × 1220 mm; en madera maciza el proveedor puede vender por metro lineal o pie de tabla. Los sobrantes quedan listados y son reutilizables.</p>
            </section>
        </div>

        <section class="plan-completo-bloque">
            <div>
                <h2>Pasos de armado</h2>
                <ol class="plan-pasos-lista">
                    <?php foreach (($definicion['pasos'] ?? []) as $paso): ?>
                        <li>
                            <b><?= e((string) $paso['titulo']) ?></b>
                            <span><?= e((string) $paso['descripcion']) ?></span>
                            <small><?= (int) $paso['minutos'] ?> min</small>
                        </li>
                    <?php endforeach; ?>
                </ol>
            </div>
            <aside>
                <h2>Herramientas</h2>
                <ul class="plan-lista">
                    <?php foreach (($definicion['herramientas'] ?? []) as $herramienta): ?>
                        <li><?= e((string) $herramienta) ?></li>
                    <?php endforeach; ?>
                </ul>
                <h2>Consejos de taller</h2>
                <ul class="plan-lista">
                    <?php foreach (($definicion['consejos'] ?? []) as $consejo): ?>
                        <li><?= e((string) $consejo) ?></li>
                    <?php endforeach; ?>
                </ul>
            </aside>
        </section>

        <?php if (!empty($referencias)): ?>
            <section class="referencias-libros">
                <h2>Del conocimiento de los libros</h2>
                <div class="referencias-grid">
                    <?php foreach ($referencias as $r): ?>
                        <article class="referencia-libro">
                            <b><?= e($r['documento']) ?><?= $r['pagina'] !== null ? ' · p. ' . (int) $r['pagina'] : '' ?></b>
                            <p><?= e(mb_substr($r['texto'], 0, 260)) ?><?= mb_strlen($r['texto']) > 260 ? '…' : '' ?></p>
                        </article>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>
    </main>

    <footer class="pie">
        <p>TallerAbierto · biblioteca de planos</p>
        <p>Plan completo: piezas, cortes, costos y pasos · verifica en obra</p>
    </footer>

    <script src="/assets/visor-imagen.js?v=<?= e((string) config('version')) ?>" defer></script>
    <script src="/assets/plantilla.js?v=<?= e((string) config('version')) ?>" defer></script>
</body>
</html>
