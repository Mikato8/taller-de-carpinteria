<?php
/** @var array{ok:bool,motor?:string,tablas?:int,latencia_ms:float,error?:string} $salud */
?>
<!doctype html>
<html lang="es-MX">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Diseñador de clóset — TallerAbierto</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/assets/estilos.css?v=<?= e((string) config('version')) ?>">
    <link rel="stylesheet" href="/assets/editor.css?v=<?= e((string) config('version')) ?>">
</head>
<body class="editor">
    <header class="cabecera">
        <a class="marca" href="/">
            <span class="marca-icono" aria-hidden="true"></span>
            TallerAbierto
        </a>
        <div class="cabecera-acciones">
            <span class="chip">Fase 1 · clóset</span>
            <button type="button" class="boton secundario pequeno" id="imprimir">Imprimir</button>
        </div>
    </header>

    <main class="app">
        <aside class="panel-form">
            <form id="formulario" novalidate>
                <div class="grupo">
                    <h2>1 · El espacio</h2>
                    <p class="ayuda">Mide el hueco donde va el mueble, no el mueble.</p>
                    <div class="fila">
                        <div class="campo">
                            <label for="ancho">Ancho (mm)</label>
                            <input id="ancho" name="ancho" type="number" inputmode="numeric" step="10" min="300" max="4000" value="1800">
                        </div>
                        <div class="campo">
                            <label for="alto">Alto (mm)</label>
                            <input id="alto" name="alto" type="number" inputmode="numeric" step="10" min="300" max="3000" value="2200">
                        </div>
                    </div>
                    <div class="fila">
                        <div class="campo">
                            <label for="fondo">Fondo (mm)</label>
                            <input id="fondo" name="fondo" type="number" inputmode="numeric" step="10" min="200" max="900" value="600">
                        </div>
                        <div class="campo">
                            <label for="zocalo">Zócalo (mm)</label>
                            <input id="zocalo" name="zocalo" type="number" inputmode="numeric" step="10" min="0" max="200" value="100">
                        </div>
                    </div>
                </div>

                <div class="grupo">
                    <h2>2 · La distribución</h2>
                    <div class="fila">
                        <div class="campo">
                            <label for="modulos">Módulos</label>
                            <select id="modulos" name="modulos">
                                <option>1</option><option>2</option><option selected>3</option><option>4</option>
                            </select>
                        </div>
                        <div class="campo">
                            <label for="puertas">Puertas</label>
                            <select id="puertas" name="puertas">
                                <option>0</option><option>1</option><option>2</option><option selected>3</option><option>4</option>
                            </select>
                        </div>
                    </div>
                    <div class="fila">
                        <div class="campo">
                            <label for="entrepanos">Entrepaños por módulo</label>
                            <select id="entrepanos" name="entrepanos">
                                <option>0</option><option>1</option><option selected>2</option><option>3</option><option>4</option>
                            </select>
                        </div>
                        <div class="campo">
                            <label for="cajones">Cajones</label>
                            <select id="cajones" name="cajones">
                                <option selected>0</option><option>1</option><option>2</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="grupo">
                    <h2>3 · Materiales</h2>
                    <div class="campo">
                        <label for="material_cuerpo">Tablero del cuerpo</label>
                        <select id="material_cuerpo" name="material_cuerpo">
                            <option value="mdf-18-blanco">MDF 18 mm blanco</option>
                        </select>
                        <small class="pista" id="pista_cuerpo"></small>
                    </div>
                    <div class="fila">
                        <div class="campo">
                            <label for="material_fondo">Fondo</label>
                            <select id="material_fondo" name="material_fondo">
                                <option value="mdf-5-blanco">MDF 5 mm</option>
                            </select>
                            <small class="pista" id="pista_fondo"></small>
                        </div>
                        <div class="campo">
                            <label for="acabado">Acabado</label>
                            <select id="acabado" name="acabado">
                                <option value="barniz-agua">Barniz agua</option>
                                <option value="laca">Laca</option>
                                <option value="pintura">Pintura</option>
                                <option value="sin_acabado">Sin acabado</option>
                            </select>
                        </div>
                    </div>
                    <label class="casilla">
                        <input id="infantil" name="infantil" type="checkbox">
                        Es para un cuarto infantil
                    </label>
                </div>

                <details class="grupo">
                    <summary>4 · Dinero (opcional)</summary>
                    <div class="fila">
                        <div class="campo">
                            <label for="margen">Margen (%)</label>
                            <input id="margen" name="margen" type="number" step="1" min="0" max="90" value="35">
                        </div>
                        <div class="campo">
                            <label for="tarifa">Tarifa por hora</label>
                            <input id="tarifa" name="tarifa" type="number" step="10" min="0" value="180">
                        </div>
                    </div>
                    <div class="fila">
                        <div class="campo">
                            <label for="instalacion">Instalación</label>
                            <input id="instalacion" name="instalacion" type="number" step="50" min="0" value="850">
                        </div>
                        <div class="campo">
                            <label for="presupuesto">Presupuesto</label>
                            <input id="presupuesto" name="presupuesto" type="number" step="500" min="0" value="0">
                        </div>
                    </div>
                </details>

                <button type="submit" class="boton ancho">Calcular</button>
                <p class="estado-calculo" id="estado" role="status" aria-live="polite"></p>
            </form>
            <p class="nota-form">
                Estimación técnica y educativa. No certifica cumplimiento de normas.
                Confirma precios con tu proveedor.
            </p>
        </aside>

        <section class="panel-resultados" aria-live="polite">
            <div class="kpis" id="kpis"></div>
            <div id="avisos" class="avisos"></div>

            <section class="seccion">
                <div class="seccion-cab">
                    <h2>Alzado</h2>
                    <span class="seccion-nota">Frente del mueble con medidas</span>
                </div>
                <div class="plano-svg" id="alzado"></div>
                <div class="metricas" id="metricas"></div>
            </section>

            <section class="seccion">
                <div class="seccion-cab">
                    <h2>Despiece</h2>
                    <span class="seccion-nota" id="despiece-nota"></span>
                </div>
                <div id="tabla-paneles"></div>
            </section>

            <section class="seccion">
                <div class="seccion-cab">
                    <h2>Corte</h2>
                    <span class="seccion-nota" id="corte-nota"></span>
                </div>
                <div id="tableros"></div>
            </section>

            <section class="seccion">
                <div class="seccion-cab">
                    <h2>Costos</h2>
                    <span class="seccion-nota">MXN · precios de referencia</span>
                </div>
                <div id="tabla-costos"></div>
            </section>
        </section>
    </main>

    <footer class="pie">
        <p>TallerAbierto · Fase 1 · clóset paramétrico</p>
        <p>Milímetros y pesos mexicanos · no indexar</p>
    </footer>

    <script type="module" src="/assets/disenador.js?v=<?= e((string) config('version')) ?>"></script>
</body>
</html>
