<?php

declare(strict_types=1);

/**
 * Posiciones de ensamble 3D por plantilla.
 * [dx, dy, dz] son ancho, alto y profundidad en mm.
 * Las posiciones son centros de pieza en el espacio (x, y, z).
 */
return [
    'silla-arquinube' => [
        'piezas' => [
            'pata delantera' => ['dim' => [35, 440, 35], 'pos' => [[0, 0, 0], [400, 0, 0]]],
            'pata trasera' => ['dim' => [35, 795, 35], 'pos' => [[0, 0, 375], [400, 0, 375]]],
            'travesaño lateral' => ['dim' => [25, 70, 373], 'pos' => [[0, 220, 0], [400, 220, 0]]],
            'travesaño frontal y posterior' => ['dim' => [340, 70, 25], 'pos' => [[47.5, 220, 0], [47.5, 220, 375]]],
            'asiento' => ['dim' => [435, 6, 410], 'pos' => [[0, 440, 0]]],
            'respaldo' => ['dim' => [410, 140, 6], 'pos' => [[12.5, 650, 375]]],
        ],
    ],
    'mesa-arquinube' => [
        'piezas' => [
            'pata' => ['dim' => [40, 750, 40], 'pos' => [[0, 0, 0], [1160, 0, 0], [0, 0, 760], [1160, 0, 760]]],
            'travesaño lateral' => ['dim' => [1120, 95, 25], 'pos' => [[40, 640, 0], [40, 640, 775]]],
            'travesaño de cabecera' => ['dim' => [25, 95, 720], 'pos' => [[0, 640, 40], [1175, 640, 40]]],
            'travesaño de refuerzo' => ['dim' => [1100, 40, 40], 'pos' => [[50, 650, 0], [50, 650, 760]]],
            'taco de fijación' => ['dim' => [25, 25, 50], 'pos' => [[20, 620, 0], [20, 620, 760], [1155, 620, 0], [1155, 620, 760], [40, 620, 20], [40, 620, 740], [1135, 620, 20], [1135, 620, 740]]],
            'tabla principal' => ['dim' => [1200, 18, 800], 'pos' => [[0, 750, 0]]],
        ],
    ],
];
