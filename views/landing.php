<?php
/** @var array{ok:bool,motor?:string,tablas?:int,latencia_ms:float,error?:string} $salud */
$tablas = $salud['ok'] ? (int) $salud['tablas'] : null;
?>
<!doctype html>
<html lang="es-MX">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>TallerAbierto — Del boceto al tablero cortado</title>
    <meta name="description" content="Diseño de muebles de madera, lista de cortes y costos en pesos mexicanos. Una herramienta para talleres y principiantes.">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/assets/estilos.css?v=<?= e((string) config('version')) ?>">
</head>
<body>
    <header class="cabecera">
        <a class="marca" href="/">
            <span class="marca-icono" aria-hidden="true"></span>
            TallerAbierto
        </a>
        <span class="chip">Fase 0 · base desplegada</span>
    </header>

    <main>
        <section class="hero">
            <div class="hero-texto">
                <p class="eyebrow">Diseño y fabricación de muebles · México</p>
                <h1>Del boceto<br><em>al tablero cortado.</em></h1>
                <p class="entrada">
                    Medidas, paneles, lista de cortes, costos en pesos y pasos de ensamble.
                    Sin jerga y sin supuestos: milímetros, MXN y normas mexicanas a la vista.
                </p>
                <div class="acciones">
                    <a class="boton" href="/disenador">Diseñar un clóset</a>
                    <a class="boton secundario" href="#siguiente">Cómo funciona</a>
                </div>
            </div>

            <figure class="plano">
                <svg viewBox="0 0 360 430" role="img" aria-label="Alzado de un clóset con medidas de 1800 por 2200 milímetros">
                    <g class="trazo">
                        <rect x="60" y="40" width="220" height="330" rx="2"/>
                        <line x1="170" y1="40" x2="170" y2="370"/>
                        <line x1="60" y1="250" x2="280" y2="250"/>
                        <rect x="74" y="62" width="84" height="176"/>
                        <rect x="182" y="62" width="84" height="176"/>
                        <circle cx="152" cy="150" r="2.4"/>
                        <circle cx="188" cy="150" r="2.4"/>
                        <path d="M60 398 v-8 M280 398 v-8 M60 394 h220"/>
                        <text x="170" y="416" text-anchor="middle">1800 mm</text>
                        <path d="M24 40 h-8 M24 370 h-8 M20 40 v330"/>
                        <text x="12" y="205" transform="rotate(-90 12 205)" text-anchor="middle">2200 mm</text>
                    </g>
                </svg>
                <figcaption>Alzado · MDF 18 mm · 2 puertas</figcaption>
            </figure>
        </section>

        <section class="tarjetas" aria-label="Qué hará TallerAbierto">
            <article>
                <span class="numero">01</span>
                <h2>Mide</h2>
                <p>Ancho, alto, fondo y obstáculos del hueco. Avisos de ergonomía, holguras y si el mueble pasa por la puerta.</p>
            </article>
            <article>
                <span class="numero">02</span>
                <h2>Calcula</h2>
                <p>Paneles con medidas, optimización sobre tableros comerciales con kerf y veta, y costo directo en pesos.</p>
            </article>
            <article>
                <span class="numero">03</span>
                <h2>Fabrica</h2>
                <p>Lista de cortes imprimible, secuencia de ensamble con herramienta y fijación, y planos en SVG y PDF.</p>
            </article>
        </section>

        <section class="estado" id="siguiente">
            <div class="estado-texto">
                <p class="eyebrow claro">Estado real, no maqueta</p>
                <h2>El motor ya calcula.</h2>
                <p>
                    Diseña un clóset con tus medidas y obtén alzado, despiece, plan de corte,
                    avisos y costos en pesos. La base de 25 tablas está aplicada en MariaDB 11.8.
                </p>
                <p><a class="boton claro" href="/disenador">Abrir el diseñador</a></p>
            </div>
            <dl class="datos">
                <div><dt>PHP</dt><dd><?= e(PHP_VERSION) ?></dd></div>
                <div><dt>Base</dt><dd><?= $salud['ok'] ? e((string) $salud['motor']) : 'sin conexión' ?></dd></div>
                <div><dt>Tablas</dt><dd><?= $tablas !== null ? $tablas : '—' ?></dd></div>
                <div><dt>Kernel</dt><dd><?= e((string) config('kernel')) ?></dd></div>
            </dl>
        </section>
    </main>

    <footer class="pie">
        <p>TallerAbierto · documento de arquitectura v1.0 · 6 de diciembre de 2026</p>
        <p>Sitio en construcción. No indexar.</p>
    </footer>
</body>
</html>
