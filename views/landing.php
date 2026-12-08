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
    <title>TallerAbierto — Diseña, corta y cobra mejor</title>
    <meta name="description" content="Diseña muebles de madera a tu medida, calcula el material y llévate el despiece, los cortes y los costos en pesos.">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/assets/estilos.css?v=<?= e((string) config('version')) ?>">
</head>
<body>
    <header class="cabecera">
        <a class="marca" href="/">
            <span class="marca-icono" aria-hidden="true"></span>
            TallerAbierto
        </a>
        <span class="chip">Para talleres y principiantes</span>
    </header>

    <main>
        <section class="hero">
            <div class="hero-texto">
                <p class="eyebrow">Diseño y fabricación de muebles · México</p>
                <h1>Del boceto<br><em>al tablero cortado.</em></h1>
                <p class="entrada">
                    Medidas reales, lista de cortes, costos en pesos y pasos de armado.
                    Todo lo que necesitas para construir sin adivinar y sin sacar cuentas a mano.
                </p>
                <div class="acciones">
                    <a class="boton" href="/disenador">Diseñar mi mueble</a>
                    <a class="boton secundario" href="/plantillas">Ver plantillas</a>
                    <a class="boton secundario" href="/conocimiento">Conocimiento</a>
                    <a class="boton secundario" href="/razonar">Razonar un diseño</a>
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
                <p class="eyebrow claro">Tu taller, sin adivinar</p>
                <h2>De la idea al corte,<br>sin sacar cuentas a mano.</h2>
                <p>
                    Elige un mueble, ajusta las medidas de tu espacio y obtén el despiece,
                    la lista de cortes, los costos en pesos y un PDF para llevar al taller.
                </p>
                <p class="acciones">
                    <a class="boton claro" href="/disenador">Diseñar mi mueble</a>
                    <a class="boton claro secundario" href="/plantillas">Ver plantillas</a>
                </p>
            </div>
            <dl class="datos">
                <div><dt>Clósets</dt><dd>A medida, con puertas, cajones y entrepaños.</dd></div>
                <div><dt>Plantillas</dt><dd>Silla, mesa, cama, banco y más, con piezas base.</dd></div>
                <div><dt>Planos</dt><dd>Ajusta las medidas y recalcula todo el despiece.</dd></div>
                <div><dt>PDF</dt><dd>Lleva cortes, costos y pasos impresos al taller.</dd></div>
            </dl>
        </section>
    </main>

    <footer class="pie">
        <p>TallerAbierto · diseño y fabricación de muebles · México</p>
        <p>Milímetros, pesos mexicanos y decisiones claras para tu taller.</p>
    </footer>
</body>
</html>
