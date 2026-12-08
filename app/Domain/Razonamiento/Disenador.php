<?php

declare(strict_types=1);

namespace App\Domain\Razonamiento;

use App\Domain\Biblioteca\Asistente;

use App\Domain\Planos\PlanEngine;
use InvalidArgumentException;

/**
 * Razonador local de diseño: interpreta una petición, descompone el mueble
 * en componentes, aplica reglas de dimensiones y genera un PlanSpec nuevo.
 * No busca una plantilla cerrada.
 */
final class Disenador
{
    /** @return array<string,mixed> */
    public static function razonar(string $peticion, ?int $usuarioId = null): array
    {
        $peticion = trim($peticion);
        if (mb_strlen($peticion) < 8) {
            throw new InvalidArgumentException('Describe qué quieres crear, para quién y con qué medidas o espacio.');
        }

        $brief = self::interpretar($peticion);
        $conocido = in_array($brief['tipo'], ['cocina', 'juguete', 'mesa', 'silla', 'cama', 'ropero'], true);
        $consulta = $conocido ? mb_substr($peticion, 0, 480) : (string) ($brief['objeto'] ?? $peticion);
        try {
            $paquete = Asistente::consultar($usuarioId, $consulta);
            $evidencias = $paquete['resultados'] ?? [];
        } catch (\Throwable $e) {
            $evidencias = [];
        }

        if (!$conocido && count($evidencias) < 2) {
            $aprendizaje = [
                'modo' => 'aprendizaje',
                'titulo' => 'Necesito aprender sobre «' . $brief['objeto'] . '»',
                'tipo' => $brief['tipo'],
                'brief' => $brief,
                'peticion' => $peticion,
                'mensaje' => 'Todavía no tengo suficiente conocimiento para crear un plano confiable de «' . $brief['objeto'] . '». Puedo registrar la solicitud de un libro o manual y, si subes uno, usarlo para razonar.',
                'temas' => [
                    'Planos o medidas de ' . $brief['objeto'],
                    'Uniones y estructura típica de ' . $brief['objeto'],
                    'Materiales y acabados para ' . $brief['objeto'],
                    'Seguridad y normativa aplicable a ' . $brief['objeto'],
                ],
                'sugerencias' => [
                    'Sube un PDF o manual a tu biblioteca y vuelve a razonar.',
                    'Indica medidas, uso y personas para acotar la búsqueda.',
                    'También puedo generar un concepto estructural básico si aceptas revisarlo por completo.',
                ],
                'citas' => [],
            ];
            if ($usuarioId !== null) {
                $aprendizaje = \App\Domain\IA\ModeloExterno::orientar($usuarioId, $aprendizaje);
            }
            return $aprendizaje;
        }

        $resultado = match ($brief['tipo']) {
            'cocina' => self::cocina($brief),
            'juguete' => self::juguete($brief),
            'mesa' => self::mesa($brief),
            'silla' => self::silla($brief),
            'cama' => self::cama($brief),
            'ropero' => self::ropero($brief),
            default => self::general($brief, $evidencias),
        };

        $resultado['modo'] = 'diseno';
        $resultado['brief'] = $brief;
        $resultado['peticion'] = $peticion;
        $resultado['citas'] = array_map(static fn (array $r): array => [
            'documento' => (string) ($r['documento'] ?? 'Fuente'),
            'pagina' => $r['pagina'] ?? null,
            'texto' => mb_substr((string) ($r['texto'] ?? ''), 0, 300),
        ], array_slice($evidencias, 0, 4));

        $paquete = PlanEngine::calcular($resultado['definicion']);
        $resultado['resumen'] = [
            'piezas' => (int) $paquete['metricas']['piezas'],
            'paneles' => count($paquete['paneles']),
            'tableros' => (int) $paquete['corte']['resumen']['tableros'],
            'costo_directo_mxn' => (float) $paquete['costos']['costo_directo_mxn'],
            'precio_con_iva_mxn' => (float) $paquete['costos']['precio_redondeado_con_iva_mxn'],
        ];
        $resultado['paneles'] = array_map(static fn (array $p): array => [
            'etiqueta' => (string) $p['etiqueta'],
            'cantidad' => (int) $p['cantidad'],
            'largo_mm' => (int) $p['largo_mm'],
            'ancho_mm' => (int) $p['ancho_mm'],
            'espesor_mm' => (int) $p['espesor_mm'],
        ], $paquete['paneles']);
        $resultado = ModeloLocal::enriquecer($resultado);
        if ($usuarioId !== null) {
            $resultado = \App\Domain\IA\ModeloExterno::enriquecer($usuarioId, $resultado);
        }

        return $resultado;
    }

    /**
     * @return array<string,mixed>
     */
    public static function interpretar(string $peticion): array
    {
        $texto = mb_strtolower($peticion);
        $tipo = 'otro';
        foreach ([
            'cocina' => ['cocina', 'alacena', 'despensa', 'barra de cocina'],
            'juguete' => ['juguete', 'coche', 'carro', 'tren', 'bloques', 'caballito'],
            'silla' => ['silla', 'sillón', 'sillon', 'asiento', 'banqueta'],
            'mesa' => ['mesa', 'escritorio', 'comedor'],
            'cama' => ['cama', 'litera', 'cabecera'],
            'ropero' => ['ropero', 'clóset', 'closet', 'armario', 'estantería', 'estanteria'],
        ] as $candidato => $palabras) {
            foreach ($palabras as $palabra) {
                if (mb_strpos($texto, $palabra) !== false) {
                    $tipo = $candidato;
                    break 2;
                }
            }
        }

        $medida = 0;
        $unidad = 'mm';
        if (preg_match('/(\d+(?:[.,]\d+)?)\s*(m|cm|mm)\b/u', $texto, $m) === 1) {
            $medida = (float) str_replace(',', '.', $m[1]);
            $unidad = $m[2];
        }
        $medidaMm = match ($unidad) {
            'm' => (int) round($medida * 1000),
            'cm' => (int) round($medida * 10),
            default => (int) round($medida),
        };
        $edad = 3;
        if (preg_match('/(\d{1,2})\s*años?/u', $texto, $m) === 1) {
            $edad = max(1, min(12, (int) $m[1]));
        }
        $presupuesto = 0;
        if (preg_match('/(?:\$|presupuesto[^0-9]{0,12})(\d[\d.,]*)/u', $texto, $m) === 1) {
            $presupuesto = (float) str_replace([',', '.'], '', $m[1]);
        }
        $objeto = 'mueble de madera';
        if (preg_match('/\b(?:un|una|unos|unas)\s+([a-záéíóúüñ][a-záéíóúüñ\s]{2,50})/u', $texto, $m) === 1) {
            $objeto = trim(preg_replace('/\s+(?:de|para|con|en)\s+.*$/u', '', $m[1]) ?? $m[1]);
            $objeto = trim(preg_replace('/^(?:mueble|objeto|cosa)\s+/u', '', $objeto) ?? $objeto);
            if ($objeto === '') $objeto = 'mueble de madera';
        }

        return [
            'tipo' => $tipo,
            'objeto' => mb_substr($objeto, 0, 80),
            'medida_mm' => $medidaMm,
            'medida_texto' => trim($medida . ' ' . $unidad),
            'edad' => $edad,
            'presupuesto' => $presupuesto,
            'texto' => $peticion,
        ];
    }

    /** @param array<string,mixed> $brief @return array<string,mixed> */
    private static function cocina(array $brief): array
    {
        $pared = $brief['medida_mm'] > 0 ? max(1200, min(6000, $brief['medida_mm'])) : 2400;
        $definicion = [
            'clave' => 'cocina-razonada-' . substr(hash('sha256', $brief['texto'] . microtime(true)), 0, 6),
            'nombre' => 'Cocina lineal razonada',
            'categoria' => 'Cocina',
            'descripcion' => 'Cocina lineal generada por razonamiento: módulos bajos, cubierta, zócalo y alacenas proporcionadas al muro disponible.',
            'advertencia' => 'Propuesta generada por reglas. Confirma instalación eléctrica, plomería, ventilación y medidas reales antes de fabricar.',
            'parametros' => [
                ['clave' => 'pared', 'etiqueta' => 'Pared disponible (mm)', 'min' => 1200, 'max' => 6000, 'default' => $pared, 'paso' => 50],
            ],
            'piezas' => [
                ['etiqueta' => 'costado de módulo bajo', 'cantidad' => 'floor(pared / 600) + 1', 'largo' => '850', 'ancho' => '600', 'espesor' => '18', 'material' => 'cuerpo', 'cantos' => '0'],
                ['etiqueta' => 'piso de módulo bajo', 'cantidad' => 'floor(pared / 600)', 'largo' => 'round(pared / floor(pared / 600)) - 36', 'ancho' => '560', 'espesor' => '18', 'material' => 'cuerpo', 'cantos' => '0'],
                ['etiqueta' => 'puerta baja', 'cantidad' => 'floor(pared / 600)', 'largo' => 'round(pared / floor(pared / 600)) - 4', 'ancho' => '700', 'espesor' => '18', 'material' => 'cuerpo', 'cantos' => '0'],
                ['etiqueta' => 'cubierta', 'cantidad' => '1', 'largo' => 'pared', 'ancho' => '600', 'espesor' => '30', 'material' => 'cuerpo', 'cantos' => '0'],
                ['etiqueta' => 'zócalo', 'cantidad' => '1', 'largo' => 'pared', 'ancho' => '100', 'espesor' => '18', 'material' => 'cuerpo', 'cantos' => '0'],
                ['etiqueta' => 'costado de alacena', 'cantidad' => 'floor(pared / 800) + 1', 'largo' => '700', 'ancho' => '320', 'espesor' => '18', 'material' => 'cuerpo', 'cantos' => '0'],
                ['etiqueta' => 'puerta de alacena', 'cantidad' => 'floor(pared / 800)', 'largo' => 'round(pared / floor(pared / 800)) - 4', 'ancho' => '680', 'espesor' => '18', 'material' => 'cuerpo', 'cantos' => '0'],
            ],
            'pasos' => [
                ['titulo' => 'Confirmar el espacio', 'descripcion' => 'Mide pared, enchufes, tuberías y altura libre; ajusta la pared en el editor.', 'minutos' => 20],
                ['titulo' => 'Armar módulos bajos', 'descripcion' => 'Corta costados, pisos y puertas; arma los módulos y verifica escuadra.', 'minutos' => 90],
                ['titulo' => 'Cubierta y zócalo', 'descripcion' => 'Fija cubierta y zócalo; deja salida para instalaciones.', 'minutos' => 40],
                ['titulo' => 'Alacenas', 'descripcion' => 'Arma y ancla las alacenas a la pared con refuerzo.', 'minutos' => 50],
                ['titulo' => 'Puertas y ajuste', 'descripcion' => 'Instala puertas, ajusta holguras y revisa estabilidad.', 'minutos' => 30],
            ],
        ];

        return [
            'titulo' => 'Cocina lineal razonada',
            'tipo' => 'cocina',
            'razonamiento' => [
                'Interpreté una cocina lineal para una pared de ' . $pared . ' mm.',
                'Dividí el frente en módulos de 600 mm y alacenas de 800 mm.',
                'Fijé altura de trabajo 850 mm, profundidad baja 600 mm y alacena 320 mm.',
                'Generé costados, pisos, puertas, cubierta y zócalo; no usé una plantilla cerrada.',
                'La cubierta y las instalaciones deben validarse en obra.',
            ],
            'definicion' => $definicion,
        ];
    }

    /** @param array<string,mixed> $brief @return array<string,mixed> */
    private static function juguete(array $brief): array
    {
        $texto = mb_strtolower((string) $brief['texto']);
        $subtipo = 'coche';
        foreach (['tren' => ['tren'], 'bloques' => ['bloques', 'cubos'], 'cocina' => ['cocina'], 'caballito' => ['caballito']] as $clave => $palabras) {
            foreach ($palabras as $palabra) {
                if (mb_strpos($texto, $palabra) !== false) { $subtipo = $clave; break 2; }
            }
        }
        $edad = (int) $brief['edad'];
        $largo = 160 + $edad * 20;
        $ancho = 80 + $edad * 5;
        $piezas = match ($subtipo) {
            'tren' => [
                ['etiqueta' => 'cuerpo de locomotora', 'cantidad' => '1', 'largo' => (string) $largo, 'ancho' => (string) $ancho, 'espesor' => '18', 'material' => 'cuerpo'],
                ['etiqueta' => 'vagón', 'cantidad' => '2', 'largo' => (string) ($largo - 20), 'ancho' => (string) $ancho, 'espesor' => '18', 'material' => 'cuerpo'],
                ['etiqueta' => 'rueda', 'cantidad' => '8', 'largo' => '45', 'ancho' => '45', 'espesor' => '18', 'material' => 'cuerpo'],
                ['etiqueta' => 'eje', 'cantidad' => '4', 'largo' => (string) ($ancho + 10), 'ancho' => '18', 'espesor' => '18', 'material' => 'cuerpo'],
            ],
            'bloques' => [
                ['etiqueta' => 'cubo', 'cantidad' => (string) (6 + $edad), 'largo' => '50', 'ancho' => '50', 'espesor' => '50', 'material' => 'cuerpo'],
                ['etiqueta' => 'listón', 'cantidad' => (string) (4 + $edad), 'largo' => (string) (100 + $edad * 10), 'ancho' => '30', 'espesor' => '30', 'material' => 'cuerpo'],
            ],
            'cocina' => [
                ['etiqueta' => 'cuerpo de cocina', 'cantidad' => '1', 'largo' => (string) $largo, 'ancho' => (string) $ancho, 'espesor' => '18', 'material' => 'cuerpo'],
                ['etiqueta' => 'tapa', 'cantidad' => '1', 'largo' => (string) $largo, 'ancho' => (string) ($ancho + 20), 'espesor' => '18', 'material' => 'cuerpo'],
                ['etiqueta' => 'puerta', 'cantidad' => '1', 'largo' => (string) (($largo / 2) - 4), 'ancho' => '300', 'espesor' => '18', 'material' => 'cuerpo'],
            ],
            default => [
                ['etiqueta' => 'cuerpo de coche', 'cantidad' => '1', 'largo' => (string) $largo, 'ancho' => (string) $ancho, 'espesor' => '18', 'material' => 'cuerpo'],
                ['etiqueta' => 'cabina', 'cantidad' => '1', 'largo' => (string) ($largo / 2), 'ancho' => '60', 'espesor' => '18', 'material' => 'cuerpo'],
                ['etiqueta' => 'rueda', 'cantidad' => '4', 'largo' => '45', 'ancho' => '45', 'espesor' => '18', 'material' => 'cuerpo'],
                ['etiqueta' => 'eje', 'cantidad' => '2', 'largo' => (string) ($ancho + 10), 'ancho' => '18', 'espesor' => '18', 'material' => 'cuerpo'],
            ],
        };
        foreach ($piezas as &$pieza) {
            if (!isset($pieza['cantos'])) $pieza['cantos'] = '0';
        }
        unset($pieza);

        return [
            'titulo' => 'Juguete de madera razonado: ' . $subtipo,
            'tipo' => 'juguete',
            'razonamiento' => [
                'Interpreté un juguete para ' . $edad . ' años, variante «' . $subtipo . '».',
                'Escalé las piezas según la edad para que sean manejables y seguras.',
                'Propuse cantos redondeados, piezas grandes y acabado apto para niños.',
                'No usé una plantilla cerrada: generé cuerpo, ruedas, ejes o bloques según el caso.',
            ],
            'definicion' => [
                'clave' => 'juguete-razonado-' . substr(hash('sha256', $brief['texto'] . microtime(true)), 0, 6),
                'nombre' => 'Juguete razonado: ' . $subtipo,
                'categoria' => 'Infantil',
                'descripcion' => 'Juguete generado por reglas para ' . $edad . ' años, variante ' . $subtipo . '.',
                'advertencia' => 'No es un producto certificado. Revisa piezas pequeñas, cantos, pintura apta para niños y supervisión adulta.',
                'parametros' => [
                    ['clave' => 'edad', 'etiqueta' => 'Edad (años)', 'min' => 1, 'max' => 12, 'default' => $edad, 'paso' => 1],
                ],
                'piezas' => $piezas,
                'pasos' => [
                    ['titulo' => 'Ajustar a la edad', 'descripcion' => 'Confirma tamaño y piezas; a menor edad, piezas más grandes.', 'minutos' => 15],
                    ['titulo' => 'Cortar y lijar', 'descripcion' => 'Corta y redondea cantos; elimina astillas.', 'minutos' => 30],
                    ['titulo' => 'Perforar y armar', 'descripcion' => 'Perfora ejes y uniones; prueba el movimiento antes de encolar.', 'minutos' => 30],
                    ['titulo' => 'Acabado seguro', 'descripcion' => 'Aplica pintura o barniz apto para niños y deja secar.', 'minutos' => 20],
                ],
            ],
        ];
    }

    /** @param array<string,mixed> $brief @return array<string,mixed> */
    private static function mesa(array $brief): array
    {
        $ancho = $brief['medida_mm'] > 0 ? max(600, min(2400, $brief['medida_mm'])) : 1200;
        $fondo = 800; $alto = 750;
        return self::simple('Mesa razonada', 'Mesa', $brief, [
            ['clave' => 'ancho', 'etiqueta' => 'Ancho (mm)', 'min' => 600, 'max' => 2400, 'default' => $ancho, 'paso' => 50],
            ['clave' => 'alto', 'etiqueta' => 'Alto (mm)', 'min' => 600, 'max' => 1000, 'default' => $alto, 'paso' => 10],
            ['clave' => 'fondo', 'etiqueta' => 'Fondo (mm)', 'min' => 500, 'max' => 1000, 'default' => $fondo, 'paso' => 50],
        ], [
            ['etiqueta' => 'tapa', 'cantidad' => '1', 'largo' => 'ancho', 'ancho' => 'fondo', 'espesor' => '30', 'material' => 'cuerpo'],
            ['etiqueta' => 'pata', 'cantidad' => '4', 'largo' => 'alto - 30', 'ancho' => '70', 'espesor' => '70', 'material' => 'cuerpo'],
            ['etiqueta' => 'travesaño', 'cantidad' => '2', 'largo' => 'ancho - 140', 'ancho' => '70', 'espesor' => '25', 'material' => 'cuerpo'],
        ], 'Mesa generada por reglas: tapa, cuatro patas y dos travesaños.');
    }

    /** @param array<string,mixed> $brief @return array<string,mixed> */
    private static function silla(array $brief): array
    {
        $ancho = $brief['medida_mm'] > 0 ? max(350, min(700, $brief['medida_mm'])) : 450;
        return self::simple('Silla razonada', 'Asientos', $brief, [
            ['clave' => 'ancho', 'etiqueta' => 'Ancho de asiento (mm)', 'min' => 350, 'max' => 700, 'default' => $ancho, 'paso' => 10],
            ['clave' => 'alto', 'etiqueta' => 'Alto total (mm)', 'min' => 600, 'max' => 1100, 'default' => 850, 'paso' => 10],
        ], [
            ['etiqueta' => 'asiento', 'cantidad' => '1', 'largo' => 'ancho', 'ancho' => 'ancho - 50', 'espesor' => '18', 'material' => 'cuerpo'],
            ['etiqueta' => 'pata', 'cantidad' => '4', 'largo' => 'alto - 18', 'ancho' => '40', 'espesor' => '40', 'material' => 'cuerpo'],
            ['etiqueta' => 'respaldo', 'cantidad' => '1', 'largo' => 'ancho', 'ancho' => '160', 'espesor' => '18', 'material' => 'cuerpo'],
        ], 'Silla generada por reglas: asiento, cuatro patas y respaldo.');
    }

    /** @param array<string,mixed> $brief @return array<string,mixed> */
    private static function cama(array $brief): array
    {
        $ancho = $brief['medida_mm'] > 0 ? max(800, min(2000, $brief['medida_mm'])) : 1000;
        return self::simple('Cama razonada', 'Camas', $brief, [
            ['clave' => 'ancho', 'etiqueta' => 'Ancho (mm)', 'min' => 800, 'max' => 2000, 'default' => $ancho, 'paso' => 50],
            ['clave' => 'largo', 'etiqueta' => 'Largo (mm)', 'min' => 1800, 'max' => 2200, 'default' => 2000, 'paso' => 50],
        ], [
            ['etiqueta' => 'cabecera', 'cantidad' => '1', 'largo' => 'ancho', 'ancho' => '600', 'espesor' => '18', 'material' => 'cuerpo'],
            ['etiqueta' => 'base', 'cantidad' => '1', 'largo' => 'largo', 'ancho' => 'ancho', 'espesor' => '18', 'material' => 'cuerpo'],
            ['etiqueta' => 'pata', 'cantidad' => '4', 'largo' => '300', 'ancho' => '70', 'espesor' => '70', 'material' => 'cuerpo'],
        ], 'Cama generada por reglas: cabecera, base y patas.');
    }

    /** @param array<string,mixed> $brief @return array<string,mixed> */
    private static function ropero(array $brief): array
    {
        $ancho = $brief['medida_mm'] > 0 ? max(600, min(3000, $brief['medida_mm'])) : 1200;
        return self::simple('Ropero razonado', 'Almacenaje', $brief, [
            ['clave' => 'ancho', 'etiqueta' => 'Ancho (mm)', 'min' => 600, 'max' => 3000, 'default' => $ancho, 'paso' => 50],
            ['clave' => 'alto', 'etiqueta' => 'Alto (mm)', 'min' => 1500, 'max' => 2600, 'default' => 2000, 'paso' => 50],
            ['clave' => 'fondo', 'etiqueta' => 'Fondo (mm)', 'min' => 350, 'max' => 700, 'default' => 600, 'paso' => 25],
        ], [
            ['etiqueta' => 'costado', 'cantidad' => '2', 'largo' => 'alto', 'ancho' => 'fondo', 'espesor' => '18', 'material' => 'cuerpo'],
            ['etiqueta' => 'techo y piso', 'cantidad' => '2', 'largo' => 'ancho - 36', 'ancho' => 'fondo', 'espesor' => '18', 'material' => 'cuerpo'],
            ['etiqueta' => 'entrepaño', 'cantidad' => '3', 'largo' => 'ancho - 36', 'ancho' => 'fondo - 20', 'espesor' => '18', 'material' => 'cuerpo'],
            ['etiqueta' => 'puerta', 'cantidad' => '2', 'largo' => 'round(alto / 2) - 4', 'ancho' => 'round(ancho / 2) - 4', 'espesor' => '18', 'material' => 'cuerpo'],
        ], 'Ropero generado por reglas: costados, techo, piso, entrepaños y puertas.');
    }

    /**
     * Concepto estructural para objetos fuera de las familias conocidas,
     * usando como base la evidencia recuperada del corpus.
     * @param array<string,mixed> $brief
     * @param list<array<string,mixed>> $evidencias
     * @return array<string,mixed>
     */
    private static function general(array $brief, array $evidencias): array
    {
        $ancho = $brief['medida_mm'] > 0 ? max(300, min(3000, $brief['medida_mm'])) : 800;
        $nombre = 'Concepto estructural de ' . ($brief['objeto'] ?? 'mueble');
        $piezas = [
            ['etiqueta' => 'base', 'cantidad' => '1', 'largo' => 'ancho', 'ancho' => 'fondo', 'espesor' => '18', 'material' => 'cuerpo', 'cantos' => '0'],
            ['etiqueta' => 'costado', 'cantidad' => '2', 'largo' => 'alto', 'ancho' => 'fondo', 'espesor' => '18', 'material' => 'cuerpo', 'cantos' => '0'],
            ['etiqueta' => 'tapa', 'cantidad' => '1', 'largo' => 'ancho', 'ancho' => 'fondo', 'espesor' => '18', 'material' => 'cuerpo', 'cantos' => '0'],
            ['etiqueta' => 'fondo', 'cantidad' => '1', 'largo' => 'ancho - 36', 'ancho' => 'alto - 36', 'espesor' => '5', 'material' => 'fondo', 'cantos' => '0'],
            ['etiqueta' => 'entrepaño', 'cantidad' => '2', 'largo' => 'ancho - 36', 'ancho' => 'fondo - 20', 'espesor' => '18', 'material' => 'cuerpo', 'cantos' => '0'],
        ];

        return [
            'titulo' => $nombre,
            'tipo' => $brief['tipo'],
            'razonamiento' => [
                'No había una familia específica para «' . ($brief['objeto'] ?? 'el objeto') . '», pero encontré ' . count($evidencias) . ' referencias en el corpus.',
                'Usé una descomposición estructural mínima: base, costados, tapa, fondo y entrepaños.',
                'Apliqué reglas generales de proporción y espesores; el resultado es un concepto, no un diseño verificado.',
                'Las citas muestran de dónde salió el contexto; si el objeto requiere otra estructura, súbelo como libro y el razonador podrá especializarse.',
            ],
            'definicion' => [
                'clave' => 'concepto-' . substr(hash('sha256', $brief['texto'] . microtime(true)), 0, 6),
                'nombre' => $nombre,
                'categoria' => 'Concepto',
                'descripcion' => 'Concepto estructural generado por razonamiento general a partir de la petición y las referencias disponibles.',
                'advertencia' => 'Concepto estructural básico. No es un diseño verificado del objeto solicitado; revisa estructura, seguridad y uso antes de fabricar.',
                'parametros' => [
                    ['clave' => 'ancho', 'etiqueta' => 'Ancho (mm)', 'min' => 300, 'max' => 3000, 'default' => $ancho, 'paso' => 50],
                    ['clave' => 'alto', 'etiqueta' => 'Alto (mm)', 'min' => 300, 'max' => 2500, 'default' => 800, 'paso' => 50],
                    ['clave' => 'fondo', 'etiqueta' => 'Fondo (mm)', 'min' => 200, 'max' => 1000, 'default' => 400, 'paso' => 50],
                ],
                'piezas' => $piezas,
                'pasos' => [
                    ['titulo' => 'Revisar el concepto', 'descripcion' => 'Confirma que la estructura básica tenga sentido para el objeto solicitado.', 'minutos' => 20],
                    ['titulo' => 'Ajustar medidas', 'descripcion' => 'Cambia ancho, alto y fondo según el uso real.', 'minutos' => 15],
                    ['titulo' => 'Validar y fabricar', 'descripcion' => 'Revisa estabilidad, uniones y seguridad antes de cortar.', 'minutos' => 30],
                ],
            ],
        ];
    }

    /** @param array<string,mixed> $brief @return array<string,mixed> */
    private static function generico(array $brief): array
    {
        return self::mesa($brief);
    }

    /**
     * @param list<array<string,mixed>> $parametros
     * @param list<array<string,mixed>> $piezas
     * @param list<array<string,mixed>> $pasos
     * @return array<string,mixed>
     */
    private static function simple(string $nombre, string $categoria, array $brief, array $parametros, array $piezas, string $descripcion): array
    {
        foreach ($piezas as &$pieza) {
            if (!isset($pieza['cantos'])) $pieza['cantos'] = '0';
        }
        unset($pieza);

        return [
            'titulo' => $nombre,
            'tipo' => 'mueble',
            'razonamiento' => [
                'Interpreté una petición de ' . mb_strtolower($nombre) . '.',
                'Descompuse el mueble en ' . count($piezas) . ' tipos de componente.',
                'Calculé medidas a partir de la petición y reglas de proporción.',
                'Generé un plano nuevo; no usé una plantilla cerrada.',
            ],
            'definicion' => [
                'clave' => 'razonado-' . substr(hash('sha256', $brief['texto'] . microtime(true)), 0, 6),
                'nombre' => $nombre,
                'categoria' => $categoria,
                'descripcion' => $descripcion,
                'advertencia' => 'Propuesta generada por reglas. Revisa medidas, estabilidad y seguridad antes de fabricar.',
                'parametros' => $parametros,
                'piezas' => $piezas,
                'pasos' => [
                    ['titulo' => 'Revisar medidas', 'descripcion' => 'Confirma el espacio y ajusta los parámetros.', 'minutos' => 15],
                    ['titulo' => 'Cortar y armar', 'descripcion' => 'Corta las piezas, prueba en seco y ensambla.', 'minutos' => 60],
                    ['titulo' => 'Acabado y revisión', 'descripcion' => 'Lija, aplica acabado y revisa estabilidad.', 'minutos' => 30],
                ],
            ],
        ];
    }
}
