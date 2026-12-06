<?php

declare(strict_types=1);

/**
 * Plantillas base derivadas de los manuales Arquinube/TocoMadera.
 * Todas las medidas están en milímetros; la fuente cita página 2 del manual.
 * Licencia original: Creative Commons BY-SA (TocoMadera).
 */
return [
    'silla-arquinube' => [
        'nombre' => 'Silla',
        'descripcion' => 'Silla de estructura en madera con asiento y respaldo de tablero delgado. Manual Arquinube/TocoMadera.',
        'fuente' => 'Arquinube · Silla',
        'pagina_fuente' => 2,
        'dimensiones' => ['ancho_mm' => 435, 'alto_mm' => 795, 'fondo_mm' => 410],
        'herrajes' => ['tornillo-4x50' => 8, 'tarugo-8x30' => 8],
        'pasos' => [
            ['titulo' => 'Preparar piezas', 'descripcion' => 'Corta patas, travesaños, asiento y respaldo; marca cada pieza con lápiz.', 'minutos' => 25],
            ['titulo' => 'Perforar patas', 'descripcion' => 'Usa las plantillas P1/P2 del manual y broca de 7 mm para los barrenos pasantes.', 'minutos' => 25],
            ['titulo' => 'Armar estructura', 'descripcion' => 'Une patas con travesaños; comprueba escuadra antes de apretar.', 'minutos' => 25],
            ['titulo' => 'Asiento y respaldo', 'descripcion' => 'Fija asiento y respaldo; lija y aplica acabado.', 'minutos' => 20],
        ],
        'piezas' => [
            ['etiqueta' => 'pata delantera', 'cantidad' => 2, 'largo_mm' => 440, 'ancho_mm' => 35, 'espesor_mm' => 35, 'rol' => 'estructura', 'cantos_mm' => 0],
            ['etiqueta' => 'pata trasera', 'cantidad' => 2, 'largo_mm' => 795, 'ancho_mm' => 35, 'espesor_mm' => 35, 'rol' => 'estructura', 'cantos_mm' => 0],
            ['etiqueta' => 'travesaño lateral', 'cantidad' => 2, 'largo_mm' => 373, 'ancho_mm' => 70, 'espesor_mm' => 25, 'rol' => 'estructura', 'cantos_mm' => 0],
            ['etiqueta' => 'travesaño frontal y posterior', 'cantidad' => 2, 'largo_mm' => 340, 'ancho_mm' => 70, 'espesor_mm' => 25, 'rol' => 'estructura', 'cantos_mm' => 0],
            ['etiqueta' => 'asiento', 'cantidad' => 1, 'largo_mm' => 435, 'ancho_mm' => 410, 'espesor_mm' => 6, 'rol' => 'asiento', 'cantos_mm' => 1690, 'material_rol' => 'fondo'],
            ['etiqueta' => 'respaldo', 'cantidad' => 1, 'largo_mm' => 410, 'ancho_mm' => 140, 'espesor_mm' => 6, 'rol' => 'respaldo', 'cantos_mm' => 1100, 'material_rol' => 'fondo'],
        ],
    ],
    'mesa-arquinube' => [
        'nombre' => 'Mesa',
        'descripcion' => 'Mesa de 120 × 80 × 76 cm con patas de 4 × 4 cm y travesaños. Manual Arquinube/TocoMadera.',
        'fuente' => 'Arquinube · Mesa',
        'pagina_fuente' => 2,
        'dimensiones' => ['ancho_mm' => 1200, 'alto_mm' => 760, 'fondo_mm' => 800],
        'herrajes' => ['tornillo-4x50' => 12, 'minifix-15' => 8],
        'pasos' => [
            ['titulo' => 'Cortar piezas', 'descripcion' => 'Corta patas, travesaños, tacos y tabla principal.', 'minutos' => 30],
            ['titulo' => 'Perforar patas y travesaños', 'descripcion' => 'Sigue las plantillas del manual; broca de 7 mm para los barrenos.', 'minutos' => 25],
            ['titulo' => 'Armar bastidor', 'descripcion' => 'Une patas y travesaños; verifica escuadra y nivel.', 'minutos' => 30],
            ['titulo' => 'Fijar tapa', 'descripcion' => 'Fija la tabla principal y refuerza; lija y acaba.', 'minutos' => 20],
        ],
        'piezas' => [
            ['etiqueta' => 'pata', 'cantidad' => 4, 'largo_mm' => 750, 'ancho_mm' => 40, 'espesor_mm' => 40, 'rol' => 'estructura', 'cantos_mm' => 0],
            ['etiqueta' => 'travesaño lateral', 'cantidad' => 2, 'largo_mm' => 1120, 'ancho_mm' => 95, 'espesor_mm' => 25, 'rol' => 'estructura', 'cantos_mm' => 0],
            ['etiqueta' => 'travesaño de cabecera', 'cantidad' => 2, 'largo_mm' => 720, 'ancho_mm' => 95, 'espesor_mm' => 25, 'rol' => 'estructura', 'cantos_mm' => 0],
            ['etiqueta' => 'travesaño de refuerzo', 'cantidad' => 2, 'largo_mm' => 735, 'ancho_mm' => 95, 'espesor_mm' => 25, 'rol' => 'estructura', 'cantos_mm' => 0],
            ['etiqueta' => 'taco de fijación', 'cantidad' => 8, 'largo_mm' => 50, 'ancho_mm' => 25, 'espesor_mm' => 25, 'rol' => 'estructura', 'cantos_mm' => 0],
            ['etiqueta' => 'tabla principal', 'cantidad' => 1, 'largo_mm' => 1200, 'ancho_mm' => 800, 'espesor_mm' => 18, 'rol' => 'tapa', 'cantos_mm' => 4000],
        ],
    ],
    'cama-1-plaza-arquinube' => [
        'nombre' => 'Cama 1 plaza',
        'descripcion' => 'Cama simple con cabecera y piecera de listones y parrilla de tablas. Manual Arquinube/TocoMadera.',
        'fuente' => 'Arquinube · Cama 1 plaza',
        'pagina_fuente' => 2,
        'dimensiones' => ['ancho_mm' => 1900, 'alto_mm' => 590, 'fondo_mm' => 820],
        'herrajes' => ['tornillo-4x50' => 42, 'tarugo-8x30' => 16],
        'pasos' => [
            ['titulo' => 'Cortar listones y patas', 'descripcion' => 'Corta las piezas de cabecera, piecera, laterales y parrilla.', 'minutos' => 45],
            ['titulo' => 'Perforar patas y travesaños', 'descripcion' => 'Usa las plantillas de patas y travesaños; brocas de 7 y 18 mm.', 'minutos' => 35],
            ['titulo' => 'Armar cabecera y piecera', 'descripcion' => 'Une patas y travesaños; comprueba escuadra.', 'minutos' => 35],
            ['titulo' => 'Armar bastidor y parrilla', 'descripcion' => 'Une laterales, soportes y tablas de parrilla; lija y acaba.', 'minutos' => 40],
        ],
        'piezas' => [
            ['etiqueta' => 'pata piecera', 'cantidad' => 2, 'largo_mm' => 360, 'ancho_mm' => 45, 'espesor_mm' => 45, 'rol' => 'estructura', 'cantos_mm' => 0],
            ['etiqueta' => 'pata cabecera', 'cantidad' => 2, 'largo_mm' => 590, 'ancho_mm' => 45, 'espesor_mm' => 45, 'rol' => 'estructura', 'cantos_mm' => 0],
            ['etiqueta' => 'travesaño cabecera/piecera/frontal', 'cantidad' => 5, 'largo_mm' => 805, 'ancho_mm' => 95, 'espesor_mm' => 25, 'rol' => 'estructura', 'cantos_mm' => 0],
            ['etiqueta' => 'travesaño lateral', 'cantidad' => 2, 'largo_mm' => 1900, 'ancho_mm' => 95, 'espesor_mm' => 25, 'rol' => 'estructura', 'cantos_mm' => 0],
            ['etiqueta' => 'soporte parrilla', 'cantidad' => 5, 'largo_mm' => 1820, 'ancho_mm' => 25, 'espesor_mm' => 25, 'rol' => 'estructura', 'cantos_mm' => 0],
            ['etiqueta' => 'tabla parrilla', 'cantidad' => 14, 'largo_mm' => 820, 'ancho_mm' => 95, 'espesor_mm' => 25, 'rol' => 'parrilla', 'cantos_mm' => 0],
        ],
    ],
    'banco-estante-arquinube' => [
        'nombre' => 'Banco-estante',
        'descripcion' => 'Banco con estante inferior, 137.5 × 40 × 41.5 cm. Manual Arquinube/TocoMadera.',
        'fuente' => 'Arquinube · Banco estante',
        'pagina_fuente' => 2,
        'dimensiones' => ['ancho_mm' => 1375, 'alto_mm' => 415, 'fondo_mm' => 400],
        'herrajes' => ['tornillo-4x50' => 24, 'tarugo-8x30' => 8],
        'pasos' => [
            ['titulo' => 'Cortar patas y travesaños', 'descripcion' => 'Corta patas, soportes, travesaños y tapas.', 'minutos' => 35],
            ['titulo' => 'Perforar patas', 'descripcion' => 'Sigue la plantilla de pata; broca de 7 mm.', 'minutos' => 20],
            ['titulo' => 'Armar bastidor', 'descripcion' => 'Une patas y travesaños; verifica escuadra.', 'minutos' => 30],
            ['titulo' => 'Fijar tapas', 'descripcion' => 'Fija tapa superior y estante; lija y acaba.', 'minutos' => 25],
        ],
        'piezas' => [
            ['etiqueta' => 'pata', 'cantidad' => 4, 'largo_mm' => 400, 'ancho_mm' => 35, 'espesor_mm' => 35, 'rol' => 'estructura', 'cantos_mm' => 0],
            ['etiqueta' => 'soporte intermedio', 'cantidad' => 4, 'largo_mm' => 330, 'ancho_mm' => 35, 'espesor_mm' => 35, 'rol' => 'estructura', 'cantos_mm' => 0],
            ['etiqueta' => 'travesaño corto', 'cantidad' => 8, 'largo_mm' => 330, 'ancho_mm' => 35, 'espesor_mm' => 35, 'rol' => 'estructura', 'cantos_mm' => 0],
            ['etiqueta' => 'travesaño largo', 'cantidad' => 4, 'largo_mm' => 1305, 'ancho_mm' => 35, 'espesor_mm' => 35, 'rol' => 'estructura', 'cantos_mm' => 0],
            ['etiqueta' => 'tapa', 'cantidad' => 2, 'largo_mm' => 1375, 'ancho_mm' => 400, 'espesor_mm' => 18, 'rol' => 'tapa', 'cantos_mm' => 3550],
            ['etiqueta' => 'estante delgado', 'cantidad' => 1, 'largo_mm' => 1375, 'ancho_mm' => 400, 'espesor_mm' => 6, 'rol' => 'entrepano', 'cantos_mm' => 3550, 'material_rol' => 'fondo'],
        ],
    ],
];
