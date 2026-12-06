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

    'banca-homestead-ana-white' => [
        'nombre' => 'Banca Homestead',
        'descripcion' => 'Banca compacta de comedor con asiento de 2x12 y base de 2x4. Plan gratuito de Ana White; medidas convertidas de pulgadas a mm.',
        'fuente' => 'Ana White · Small Homestead Dining Bench',
        'url' => 'https://www.ana-white.com/woodworking-projects/small-homestead-dining-bench',
        'pagina_fuente' => 0,
        'dimensiones' => ['ancho_mm' => 1321, 'alto_mm' => 457, 'fondo_mm' => 286],
        'herrajes' => ['tornillo-4x50' => 20],
        'advertencia' => 'Las patas y travesaños llevan cortes a 10° fuera de escuadra; el motor calcula rectángulos, no biseles. Revisa el plan original y usa una ingletadora.',
        'pasos' => [
            ['titulo' => 'Cortar asiento y patas', 'descripcion' => 'Corta el asiento a 52" y las cuatro patas a 15-1/4" con 10° en ambos extremos.', 'minutos' => 30],
            ['titulo' => 'Armar marcos laterales', 'descripcion' => 'Une cada par de patas con travesaños superior e inferior; verifica escuadra.', 'minutos' => 30],
            ['titulo' => 'Fijar asiento', 'descripcion' => 'Coloca los marcos a 4" de los extremos y fija el asiento desde abajo.', 'minutos' => 20],
            ['titulo' => 'Travesaño largo y acabado', 'descripcion' => 'Instala el travesaño de 44", lija y aplica acabado.', 'minutos' => 25],
        ],
        'piezas' => [
            ['etiqueta' => 'asiento 2x12', 'cantidad' => 1, 'largo_mm' => 1321, 'ancho_mm' => 286, 'espesor_mm' => 38, 'rol' => 'tapa', 'cantos_mm' => 3214],
            ['etiqueta' => 'pata 2x4 (10°)', 'cantidad' => 4, 'largo_mm' => 387, 'ancho_mm' => 89, 'espesor_mm' => 38, 'rol' => 'estructura', 'cantos_mm' => 0],
            ['etiqueta' => 'travesaño superior', 'cantidad' => 2, 'largo_mm' => 133, 'ancho_mm' => 89, 'espesor_mm' => 38, 'rol' => 'estructura', 'cantos_mm' => 0],
            ['etiqueta' => 'travesaño inferior', 'cantidad' => 2, 'largo_mm' => 232, 'ancho_mm' => 89, 'espesor_mm' => 38, 'rol' => 'estructura', 'cantos_mm' => 0],
            ['etiqueta' => 'soporte superior', 'cantidad' => 2, 'largo_mm' => 260, 'ancho_mm' => 89, 'espesor_mm' => 38, 'rol' => 'estructura', 'cantos_mm' => 0],
            ['etiqueta' => 'travesaño largo 2x4', 'cantidad' => 1, 'largo_mm' => 1118, 'ancho_mm' => 89, 'espesor_mm' => 38, 'rol' => 'estructura', 'cantos_mm' => 0],
        ],
    ],
    'torre-convertible-ana-white' => [
        'nombre' => 'Torre convertible',
        'descripcion' => 'Torre de cocina que se convierte en silla alta de mesa, con marco de 2x2 y plataforma abisagrada. Plan gratuito de Ana White.',
        'fuente' => 'Ana White · Convertible Helper Tower and High Chair',
        'url' => 'https://www.ana-white.com/woodworking-projects/convertible-helper-tower-high-chair',
        'pagina_fuente' => 0,
        'dimensiones' => ['ancho_mm' => 457, 'alto_mm' => 845, 'fondo_mm' => 457],
        'herrajes' => ['tornillo-4x50' => 24],
        'advertencia' => 'Producto infantil NO certificado: el plan original advierte que no ha sido probado contra normas de sillas altas, torres, estabilidad o antivuelco. No sustituye un producto comercial certificado; requiere supervisión adulta continua.',
        'pasos' => [
            ['titulo' => 'Cortar piezas', 'descripcion' => 'Corta patas, peldaños laterales, travesaños y tablas de plataforma; lija cantos.', 'minutos' => 40],
            ['titulo' => 'Armar laterales', 'descripcion' => 'Arma dos escaleras idénticas con los peldaños en las posiciones alta y baja; no pongas peldaño medio.', 'minutos' => 35],
            ['titulo' => 'Unir laterales', 'descripcion' => 'Une los laterales con los cuatro travesaños; compara diagonales antes de apretar.', 'minutos' => 30],
            ['titulo' => 'Plataforma abisagrada', 'descripcion' => 'Une las dos tablas con bisagra de piano y recorta las esquinas para que apoye sin bailar.', 'minutos' => 35],
            ['titulo' => 'Acabado y revisión', 'descripcion' => 'Lija, aplica acabado apto para niños y revisa estabilidad antes de cada uso.', 'minutos' => 30],
        ],
        'piezas' => [
            ['etiqueta' => 'pata 2x2', 'cantidad' => 4, 'largo_mm' => 845, 'ancho_mm' => 38, 'espesor_mm' => 38, 'rol' => 'estructura', 'cantos_mm' => 0],
            ['etiqueta' => 'peldaño lateral 2x2', 'cantidad' => 6, 'largo_mm' => 292, 'ancho_mm' => 38, 'espesor_mm' => 38, 'rol' => 'estructura', 'cantos_mm' => 0],
            ['etiqueta' => 'travesaño conector 2x2', 'cantidad' => 4, 'largo_mm' => 381, 'ancho_mm' => 38, 'espesor_mm' => 38, 'rol' => 'estructura', 'cantos_mm' => 0],
            ['etiqueta' => 'tabla de plataforma 1x8', 'cantidad' => 2, 'largo_mm' => 457, 'ancho_mm' => 184, 'espesor_mm' => 19, 'rol' => 'plataforma', 'cantos_mm' => 1282],
        ],
    ],

    'mesa-centro-farmhouse-ana-white' => [
        'nombre' => 'Mesa de centro Farmhouse',
        'descripcion' => 'Mesa de centro estilo farmhouse con tapa de 2x6 y estante inferior. Plan gratuito de Ana White, descubierto en Woodworker’s Archive.',
        'fuente' => 'Ana White · Farmhouse Coffee Table',
        'url' => 'https://www.ana-white.com/woodworking-projects/farmhouse-coffee-table-beginnerunder-40',
        'pagina_fuente' => 0,
        'dimensiones' => ['ancho_mm' => 1168, 'alto_mm' => 457, 'fondo_mm' => 559],
        'herrajes' => ['tornillo-4x50' => 100],
        'advertencia' => 'Las piezas en X llevan cortes a 52° y se ajustan a escuadra en obra; el motor calcula rectángulos, no biseles. Revisa el plan original y prueba en un sobrante.',
        'pasos' => [
            ['titulo' => 'Cortar tapa, patas y estante', 'descripcion' => 'Corta 4 tablas de tapa, 4 patas, 10 tablas de estante/remates y los travesaños.', 'minutos' => 40],
            ['titulo' => 'Armar patas', 'descripcion' => 'Une patas y tablas de extremo con dos tornillos por junta y pegamento.', 'minutos' => 30],
            ['titulo' => 'Travesaños y X', 'descripcion' => 'Une los marcos con travesaños; coloca las X y ajusta los cortes a 52° en obra.', 'minutos' => 40],
            ['titulo' => 'Tapa y estante', 'descripcion' => 'Fija la tapa desde abajo y coloca las tablas del estante con separación uniforme.', 'minutos' => 30],
        ],
        'piezas' => [
            ['etiqueta' => 'tabla de tapa 2x6', 'cantidad' => 4, 'largo_mm' => 1168, 'ancho_mm' => 140, 'espesor_mm' => 38, 'rol' => 'tapa', 'cantos_mm' => 2616],
            ['etiqueta' => 'pata 2x4', 'cantidad' => 4, 'largo_mm' => 419, 'ancho_mm' => 89, 'espesor_mm' => 38, 'rol' => 'estructura', 'cantos_mm' => 0],
            ['etiqueta' => 'tabla estante/remate 2x6', 'cantidad' => 10, 'largo_mm' => 457, 'ancho_mm' => 140, 'espesor_mm' => 38, 'rol' => 'entrepano', 'cantos_mm' => 0],
            ['etiqueta' => 'travesaño 2x2', 'cantidad' => 4, 'largo_mm' => 940, 'ancho_mm' => 38, 'espesor_mm' => 38, 'rol' => 'estructura', 'cantos_mm' => 0],
            ['etiqueta' => 'pieza X 2x2 (52°)', 'cantidad' => 4, 'largo_mm' => 495, 'ancho_mm' => 38, 'espesor_mm' => 38, 'rol' => 'estructura', 'cantos_mm' => 0],
        ],
    ],
];
