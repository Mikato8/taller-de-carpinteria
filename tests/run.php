<?php

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Domain\Ajustador;
use App\Domain\Biblioteca\Extractor;
use App\Domain\Biblioteca\Propuestas;
use App\Domain\Biblioteca\Fragmentador;
use App\Domain\Catalogo;
use App\Domain\Corte\Guillotina;
use App\Domain\Conocimiento\AgrupadorPiezas;
use App\Domain\Conocimiento\Dimensiones;
use App\Domain\Costos\Calculadora;
use App\Domain\Ensamble\Generador as Ensamble;
use App\Domain\Exportacion\Svg;
use App\Domain\Kernel\Closet;
use App\Domain\Kernel\Mueble;
use App\Domain\Metricas;
use App\Domain\Planos\Formula;
use App\Domain\Planos\Ensamble3D;
use App\Domain\Planos\PlanEngine;
use App\Domain\Planos\PlanSpec;
use App\Domain\Planos\Ubicador;
use App\Domain\Razonamiento\Disenador;
use App\Domain\Reglas\Evaluador;
use App\Domain\Spec;

$total = 0;
$fallos = 0;

function prueba(string $nombre, callable $fn): void
{
    global $total, $fallos;
    $total++;
    try {
        $fn();
        echo "PASS {$nombre}\n";
    } catch (Throwable $e) {
        $fallos++;
        echo "FAIL {$nombre} :: {$e->getMessage()}\n";
    }
}

function afirmar(bool $condicion, string $mensaje): void
{
    if (!$condicion) {
        throw new RuntimeException($mensaje);
    }
}

function esperaExcepcion(callable $fn, string $contiene = ''): void
{
    try {
        $fn();
    } catch (Throwable $e) {
        if ($contiene !== '' && !str_contains($e->getMessage(), $contiene)) {
            throw new RuntimeException("Excepción distinta: {$e->getMessage()}");
        }
        return;
    }
    throw new RuntimeException('Se esperaba una excepción y no hubo.');
}

$base = [];
$base['espacio'] = ['ancho_mm' => 1800, 'alto_mm' => 2200, 'fondo_mm' => 600];
$base['parametros'] = ['modulos' => 3, 'puertas' => 3, 'entrepanos' => 2, 'cajones' => 0, 'zocalo_mm' => 100];
$base['materiales'] = ['cuerpo' => 'mdf-18-blanco', 'fondo' => 'mdf-5-blanco', 'canto' => 'canto-pvc-1'];

prueba('Spec aplica valores por defecto', function () {
    $spec = Spec::normalizar([]);
    afirmar($spec['espacio']['ancho_mm'] === 1800, 'ancho por defecto');
    afirmar($spec['parametros']['modulos'] === 3, 'módulos por defecto');
    afirmar(abs($spec['costos']['margen'] - 0.35) < 0.001, 'margen por defecto');
});

prueba('Spec rechaza medidas fuera de rango', function () {
    esperaExcepcion(fn () => Spec::normalizar(['espacio' => ['ancho_mm' => 100]]), 'entre');
});

$spec = Spec::normalizar($base);
$materiales = Catalogo::materiales();

prueba('Clóset base: 18 piezas y 10 filas de despiece', function () use ($spec, $materiales) {
    $paneles = Closet::generar($spec, $materiales);
    $m = Metricas::calcular($paneles);
    afirmar($m['piezas'] === 18, "piezas={$m['piezas']}");
    afirmar($m['paneles'] === 10, "filas={$m['paneles']}");
    afirmar($m['area_piezas_m2'] > 12 && $m['area_piezas_m2'] < 20, 'área fuera de rango');
});

prueba('Todas las piezas tienen medidas positivas', function () use ($spec, $materiales) {
    foreach (Closet::generar($spec, $materiales) as $p) {
        afirmar($p['largo_mm'] > 0 && $p['ancho_mm'] > 0 && $p['espesor_mm'] > 0, 'medida no positiva en ' . $p['etiqueta']);
        afirmar($p['cantidad'] > 0, 'cantidad no positiva');
        afirmar($p['largo_mm'] <= 2440, 'pieza mayor que el tablero: ' . $p['etiqueta']);
    }
});

prueba('Cada panel trae caja 3D y una posición por unidad', function () use ($spec, $materiales) {
    $W = $spec['espacio']['ancho_mm'] - 2 * $spec['parametros']['holgura_mm'];
    $D = $spec['espacio']['fondo_mm'] - 25;
    $H = $spec['espacio']['alto_mm'];
    foreach (Closet::generar($spec, $materiales) as $p) {
        afirmar(isset($p['dim'], $p['posiciones']), 'panel sin geometría 3D: ' . $p['etiqueta']);
        afirmar(count($p['posiciones']) === (int) $p['cantidad'], 'posiciones != cantidad en ' . $p['etiqueta']);
        afirmar($p['dim']['dx'] > 0 && $p['dim']['dy'] > 0 && $p['dim']['dz'] > 0, 'dimensión 3D inválida');
        foreach ($p['posiciones'] as $q) {
            afirmar($q['x'] >= 0 && $q['y'] >= 0 && $q['z'] >= 0, 'posición negativa');
            afirmar($q['x'] + $p['dim']['dx'] <= $W + 1, 'se sale en x: ' . $p['etiqueta']);
            afirmar($q['y'] + $p['dim']['dy'] <= $H + 1, 'se sale en y: ' . $p['etiqueta']);
            afirmar($q['z'] + $p['dim']['dz'] <= $D + 20, 'se sale en z: ' . $p['etiqueta']);
        }
    }
});

prueba('Demasiados módulos se rechaza con mensaje', function () use ($materiales) {
    $spec = Spec::normalizar(['espacio' => ['ancho_mm' => 600, 'alto_mm' => 2000, 'fondo_mm' => 400], 'parametros' => ['modulos' => 4, 'puertas' => 0]]);
    esperaExcepcion(fn () => Closet::generar($spec, $materiales), 'demasiados módulos');
});

$paneles = Closet::generar($spec, $materiales);
$plan = Guillotina::optimizar($paneles, $materiales);

prueba('El plan de corte usa tableros y conserva todas las piezas', function () use ($paneles, $plan) {
    $esperadas = 0;
    foreach ($paneles as $p) {
        $esperadas += (int) $p['cantidad'];
    }
    afirmar($plan['resumen']['tableros'] > 0, 'sin tableros');
    afirmar($plan['resumen']['piezas'] === $esperadas, "piezas del plan={$plan['resumen']['piezas']} vs {$esperadas}");
    afirmar($plan['resumen']['desperdicio_pct'] >= 0 && $plan['resumen']['desperdicio_pct'] <= 100, 'merma inválida');
});

prueba('Ninguna pieza se sale del tablero ni se traslapa', function () use ($plan) {
    foreach ($plan['tableros'] as $tablero) {
        $piezas = $tablero['piezas'];
        foreach ($piezas as $i => $a) {
            afirmar($a['x_mm'] >= 0 && $a['y_mm'] >= 0, 'coordenada negativa');
            afirmar($a['x_mm'] + $a['largo_mm'] <= $tablero['largo_mm'], 'se sale en x');
            afirmar($a['y_mm'] + $a['ancho_mm'] <= $tablero['ancho_mm'], 'se sale en y');
            foreach ($piezas as $j => $b) {
                if ($i >= $j) {
                    continue;
                }
                $traslapa = $a['x_mm'] < $b['x_mm'] + $b['largo_mm']
                    && $a['x_mm'] + $a['largo_mm'] > $b['x_mm']
                    && $a['y_mm'] < $b['y_mm'] + $b['ancho_mm']
                    && $a['y_mm'] + $a['ancho_mm'] > $b['y_mm'];
                afirmar(!$traslapa, "traslape entre {$a['id']} y {$b['id']}");
            }
        }
    }
});

prueba('Corte: orden, guía de tope y sobrantes', function () use ($plan) {
    afirmar($plan['resumen']['cortes'] > 0, 'sin cortes');
    foreach ($plan['tableros'] as $tablero) {
        $orden = 0;
        foreach ($tablero['cortes'] as $corte) {
            $orden++;
            afirmar($corte['orden'] === $orden, 'orden de corte discontinuo');
            afirmar(isset($corte['guia_mm']), 'corte sin guía');
            afirmar($corte['guia_mm'] >= 0 && $corte['guia_mm'] <= $tablero['largo_mm'], 'guía fuera del tablero');
        }
        foreach ($tablero['sobrantes'] as $s) {
            afirmar($s['largo_mm'] >= 200 && $s['ancho_mm'] >= 200, 'sobrante demasiado chico listado');
            afirmar($s['x_mm'] + $s['largo_mm'] <= $tablero['largo_mm'] + 1, 'sobrante fuera en x');
            afirmar($s['y_mm'] + $s['ancho_mm'] <= $tablero['ancho_mm'] + 1, 'sobrante fuera en y');
        }
    }
});

prueba('La veta se respeta', function () use ($plan) {
    foreach ($plan['tableros'] as $tablero) {
        foreach ($tablero['piezas'] as $p) {
            if ($p['rol'] === 'puerta') {
                afirmar($p['rotada'] === false, 'puerta rotada');
            }
        }
    }
});

prueba('El optimizador es determinista', function () use ($paneles, $materiales, $plan) {
    $otro = Guillotina::optimizar($paneles, $materiales);
    afirmar(json_encode($otro) === json_encode($plan), 'dos corridas distintas');
});

prueba('Una pieza imposible lanza error explicable', function () use ($materiales) {
    $pieza = [[
        'id' => 'x1', 'etiqueta' => 'pieza_gigante', 'rol' => 'estructura',
        'material_sku' => 'mdf-18-blanco', 'largo_mm' => 2500, 'ancho_mm' => 600,
        'espesor_mm' => 18, 'cantidad' => 1, 'veta' => 'largo', 'cantos_mm' => 0,
    ]];
    esperaExcepcion(fn () => Guillotina::optimizar($pieza, $materiales), 'no cabe');
});

prueba('Costos: margen sobre precio e IVA correctos', function () use ($spec, $paneles, $plan) {
    $c = Calculadora::calcular($spec, $paneles, $plan);
    afirmar($c['costo_directo_mxn'] > 0, 'costo directo en cero');
    afirmar($c['precio_sin_iva_mxn'] > $c['costo_directo_mxn'], 'precio menor que costo');
    $esperado = $c['costo_directo_mxn'] / (1 - 0.35);
    afirmar(abs($c['precio_sin_iva_mxn'] - $esperado) < 0.02, 'margen mal aplicado');
    afirmar(abs($c['precio_con_iva_mxn'] - $c['precio_sin_iva_mxn'] * 1.16) < 0.02, 'IVA mal aplicado');
});

prueba('Reglas: vuelco y formaldehído sin afirmar cumplimiento', function () use ($spec, $paneles, $plan) {
    $c = Calculadora::calcular($spec, $paneles, $plan);
    $avisos = Evaluador::evaluar($spec, $paneles, $plan, $c);
    $claves = array_column($avisos, 'clave');
    afirmar(in_array('vuelco_mueble_alto', $claves, true), 'falta aviso de vuelco');
    foreach ($avisos as $a) {
        $texto = mb_strtolower($a['mensaje'] . ' ' . $a['explicacion'] . ' ' . $a['referencia']);
        afirmar(!str_contains($texto, 'cumple la'), 'el aviso afirma cumplimiento');
        afirmar(!str_contains($texto, 'certificado'), 'el aviso afirma certificación');
    }
});

prueba('Reglas: aglomerado sin declaración dispara formaldehído', function () use ($base, $materiales) {
    $base['materiales']['cuerpo'] = 'aglomerado-18-blanco';
    $spec = Spec::normalizar($base);
    $paneles = Closet::generar($spec, $materiales);
    $plan = Guillotina::optimizar($paneles, $materiales);
    $c = Calculadora::calcular($spec, $paneles, $plan);
    $claves = array_column(Evaluador::evaluar($spec, $paneles, $plan, $c), 'clave');
    afirmar(in_array('formaldehido_sin_declarar', $claves, true), 'falta aviso de formaldehído');
});

prueba('Reglas: mueble infantil con barniz dispara plomo', function () use ($base, $materiales) {
    $base['uso'] = ['infantil' => true];
    $base['acabado'] = ['clave' => 'barniz-agua'];
    $spec = Spec::normalizar($base);
    $paneles = Closet::generar($spec, $materiales);
    $plan = Guillotina::optimizar($paneles, $materiales);
    $c = Calculadora::calcular($spec, $paneles, $plan);
    $claves = array_column(Evaluador::evaluar($spec, $paneles, $plan, $c), 'clave');
    afirmar(in_array('acabado_mueble_infantil', $claves, true), 'falta aviso infantil');
});

prueba('SVG válido y sin scripts', function () use ($spec, $paneles, $plan) {
    $svg = Svg::alzado($spec, $paneles);
    afirmar(str_starts_with($svg, '<svg'), 'alzado no empieza con svg');
    afirmar(substr_count($svg, '<script') === 0, 'script inyectado en alzado');
    $corte = Svg::corte($plan['tableros'][0]);
    afirmar(str_starts_with($corte, '<svg'), 'corte no empieza con svg');
    afirmar(str_contains($corte, 'TABLERO 1'), 'falta rótulo de tablero');
});

prueba('Cajones agregan piezas y herrajes', function () use ($base, $materiales) {
    $base['parametros']['cajones'] = 1;
    $spec = Spec::normalizar($base);
    $paneles = Closet::generar($spec, $materiales);
    $m = Metricas::calcular($paneles);
    afirmar($m['piezas'] === 24, "piezas con cajón={$m['piezas']}");
    $plan = Guillotina::optimizar($paneles, $materiales);
    $c = Calculadora::calcular($spec, $paneles, $plan);
    $skus = array_column($c['detalle_herrajes'], 'sku');
    afirmar(in_array('corredera-450', $skus, true), 'falta corredera');
});

prueba('Librero: defaults, despiece sin puertas y plano', function () use ($materiales) {
    $spec = Spec::normalizar(['tipo' => 'librero']);
    afirmar($spec['espacio']['ancho_mm'] === 900, 'ancho de librero');
    afirmar($spec['espacio']['alto_mm'] === 2000, 'alto de librero');
    afirmar($spec['espacio']['fondo_mm'] === 300, 'fondo de librero');
    afirmar($spec['parametros']['puertas'] === 0, 'librero con puertas por defecto');
    $paneles = Mueble::generar($spec, $materiales);
    $roles = array_column($paneles, 'rol');
    afirmar(!in_array('puerta', $roles, true), 'el librero no debe tener puertas');
    $plan = Guillotina::optimizar($paneles, $materiales);
    afirmar($plan['resumen']['tableros'] > 0, 'librero sin tableros');
    afirmar(str_contains(Svg::alzado($spec, $paneles), 'SIN PUERTAS'), 'alzado de librero');
});

prueba('Escritorio: tapa, costados, cajón y plano', function () use ($materiales) {
    $spec = Spec::normalizar(['tipo' => 'escritorio']);
    afirmar($spec['espacio']['alto_mm'] === 750, 'alto de escritorio');
    afirmar($spec['parametros']['cajones'] === 1, 'cajón por defecto');
    $paneles = Mueble::generar($spec, $materiales);
    $etiquetas = array_column($paneles, 'etiqueta');
    foreach (['tablero', 'costados', 'travesaño_trasero', 'cajon_frente'] as $clave) {
        afirmar(in_array($clave, $etiquetas, true), 'falta ' . $clave);
    }
    $plan = Guillotina::optimizar($paneles, $materiales);
    afirmar($plan['resumen']['tableros'] > 0, 'escritorio sin tableros');
    afirmar(str_contains(Svg::alzado($spec, $paneles), 'ESCRITORIO'), 'alzado de escritorio');
    $ensamble = Ensamble::generar($spec, $paneles);
    afirmar(count($ensamble['pasos']) >= 4, 'ensamble de escritorio incompleto');
});

prueba('Ajustador de escritorio conserva el alto', function () use ($materiales) {
    $spec = Spec::normalizar(['tipo' => 'escritorio']);
    $r = Ajustador::alHueco($spec, 1600, 2200);
    afirmar($r['spec']['espacio']['ancho_mm'] === 1596, 'ancho de escritorio');
    afirmar($r['spec']['espacio']['alto_mm'] === 750, 'el alto de escritorio no debe cambiar');
    afirmar($r['spec']['parametros']['puertas'] === 0, 'escritorio sin puertas');
    afirmar($r['spec']['parametros']['entrepanos'] === 0, 'escritorio sin entrepaños');
});

prueba('Ajustador lleva el mueble al hueco y recalcula módulos', function () use ($spec) {
    $r = Ajustador::alHueco($spec, 1800, 2200);
    afirmar($r['spec']['espacio']['ancho_mm'] === 1796, 'ancho ajustado incorrecto');
    afirmar($r['spec']['espacio']['alto_mm'] === 2200, 'alto ajustado incorrecto');
    afirmar($r['spec']['parametros']['modulos'] === 3, 'módulos ajustados incorrectos');
    afirmar($r['spec']['parametros']['puertas'] === 3, 'puertas ajustadas incorrectas');
    afirmar(count($r['notas']) === 3, 'notas de ajuste incompletas');
});

prueba('Ajustador rechaza un hueco imposible', function () use ($spec) {
    esperaExcepcion(fn () => Ajustador::alHueco($spec, 100, 2200), 'entre 300');
});

prueba('Ensamble: pasos ordenados, tiempos y anclaje', function () use ($spec, $paneles) {
    $e = Ensamble::generar($spec, $paneles);
    afirmar(count($e['pasos']) >= 8, 'pocos pasos');
    afirmar($e['minutos'] > 0, 'sin tiempo estimado');
    $titulos = implode(' ', array_column($e['pasos'], 'titulo'));
    afirmar(str_contains($titulos, 'Anclar'), 'falta el paso de anclaje');
    foreach ($e['pasos'] as $i => $paso) {
        afirmar($paso['orden'] === $i + 1, 'orden discontinuo');
        afirmar($paso['minutos'] > 0, 'paso sin minutos');
        afirmar($paso['seguridad'] !== [], 'paso sin seguridad');
    }
});

prueba('Biblioteca: fragmenta texto largo sin perder contenido', function () {
    $texto = str_repeat('Antes de cortar revisa la escuadra y marca la cara vista. ', 80);
    $fragmentos = Fragmentador::fragmentar($texto, 600, 80);
    afirmar(count($fragmentos) > 1, 'no dividió el texto');
    foreach ($fragmentos as $fragmento) {
        afirmar(trim($fragmento) !== '', 'fragmento vacío');
        afirmar(mb_strlen($fragmento) <= 700, 'fragmento demasiado largo');
    }
});

prueba('Biblioteca: extrae TXT y normaliza espacios', function () {
    $base = tempnam(sys_get_temp_dir(), 'ta-biblio-');
    $ruta = $base . '.txt';
    file_put_contents($ruta, "Hola   mundo\r\n\r\n\r\nSegunda línea");
    $extraido = Extractor::extraer($ruta, 'txt');
    afirmar($extraido['paginas'] === 1, 'páginas incorrectas');
    afirmar(str_contains($extraido['textos'][0]['texto'], 'Hola mundo'), 'no normalizó espacios');
    @unlink($ruta);
    @unlink($base);
});

prueba('Biblioteca: rechaza un archivo vacío', function () {
    $base = tempnam(sys_get_temp_dir(), 'ta-vacio-');
    $ruta = $base . '.txt';
    file_put_contents($ruta, "   \n\n  ");
    esperaExcepcion(fn () => Extractor::extraer($ruta, 'txt'), 'vacío');
    @unlink($ruta);
    @unlink($base);
});

prueba('Plantilla Arquinube: piezas, corte, costos y alzado', function () use ($materiales) {
    $spec = Spec::normalizar(['tipo' => 'plantilla', 'plantilla_clave' => 'mesa-arquinube']);
    afirmar($spec['tipo'] === 'plantilla', 'tipo incorrecto');
    afirmar($spec['plantilla_clave'] === 'mesa-arquinube', 'clave incorrecta');
    $paneles = Mueble::generar($spec, $materiales);
    afirmar(count($paneles) === 6, 'piezas de mesa incorrectas');
    $plan = Guillotina::optimizar($paneles, $materiales);
    afirmar($plan['resumen']['tableros'] > 0, 'mesa sin tableros');
    $costos = Calculadora::calcular($spec, $paneles, $plan);
    afirmar($costos['costo_directo_mxn'] > 0, 'mesa sin costo');
    afirmar(str_contains(Svg::alzado($spec, $paneles), 'MESA'), 'alzado de plantilla');
});

prueba('Plantilla Ana White: banca Homestead', function () use ($materiales) {
    $spec = Spec::normalizar(['tipo' => 'plantilla', 'plantilla_clave' => 'banca-homestead-ana-white']);
    $paneles = Mueble::generar($spec, $materiales);
    afirmar(count($paneles) === 6, 'piezas de banca incorrectas');
    $plan = Guillotina::optimizar($paneles, $materiales);
    afirmar($plan['resumen']['tableros'] > 0, 'banca sin tableros');
    afirmar(str_contains(Svg::alzado($spec, $paneles), 'BANCA HOMESTEAD'), 'alzado de banca');
});

prueba('Plantilla Ana White: mesa de centro Farmhouse', function () use ($materiales) {
    $spec = Spec::normalizar(['tipo' => 'plantilla', 'plantilla_clave' => 'mesa-centro-farmhouse-ana-white']);
    $paneles = Mueble::generar($spec, $materiales);
    afirmar(count($paneles) === 5, 'piezas de mesa incorrectas');
    $plan = Guillotina::optimizar($paneles, $materiales);
    afirmar($plan['resumen']['tableros'] > 0, 'mesa sin tableros');
    afirmar(str_contains(Svg::alzado($spec, $paneles), 'MESA DE CENTRO FARMHOUSE'), 'alzado de mesa');
});

prueba('Fórmulas: variables, funciones y errores', function () {
    afirmar(abs(Formula::evaluar('(ancho + 2) * 3', ['ancho' => 4]) - 18.0) < 0.001, 'aritmética');
    afirmar(abs(Formula::evaluar('max(2, 5, 3)') - 5.0) < 0.001, 'max');
    afirmar(abs(Formula::evaluar('round(ancho / 2)', ['ancho' => 5]) - 3.0) < 0.001, 'round');
    $fallo = false;
    try { Formula::evaluar('1 / 0'); } catch (InvalidArgumentException $e) { $fallo = true; }
    afirmar($fallo, 'división entre cero');
});

prueba('Planos: motor paramétrico y despiece', function () {
    $definicion = [
        'clave' => 'banco-prueba',
        'nombre' => 'Banco de prueba',
        'parametros' => [
            ['clave' => 'ancho', 'etiqueta' => 'Largo', 'min' => 600, 'max' => 1800, 'default' => 1200, 'paso' => 50],
            ['clave' => 'alto', 'etiqueta' => 'Alto', 'min' => 400, 'max' => 900, 'default' => 450, 'paso' => 10],
            ['clave' => 'fondo', 'etiqueta' => 'Fondo', 'min' => 300, 'max' => 600, 'default' => 400, 'paso' => 10],
        ],
        'piezas' => [
            ['etiqueta' => 'pata', 'cantidad' => '4', 'largo' => 'alto - 18', 'ancho' => '90', 'espesor' => '90'],
            ['etiqueta' => 'tapa', 'cantidad' => '1', 'largo' => 'ancho', 'ancho' => 'fondo', 'espesor' => '18', 'cantos' => '2 * (ancho + fondo)'],
            ['etiqueta' => 'travesaño', 'cantidad' => '2', 'largo' => 'ancho - 180', 'ancho' => '90', 'espesor' => '38'],
        ],
        'pasos' => [['titulo' => 'Cortar', 'descripcion' => 'Corta las piezas', 'minutos' => 20]],
    ];
    $paquete = PlanEngine::calcular($definicion, ['ancho' => 1200, 'alto' => 450, 'fondo' => 400]);
    afirmar(count($paquete['paneles']) === 3, 'piezas del plano');
    afirmar($paquete['corte']['resumen']['tableros'] > 0, 'corte del plano');
    afirmar($paquete['costos']['costo_directo_mxn'] > 0, 'costo del plano');
    afirmar(count($paquete['ensamble']['pasos']) === 1, 'pasos del plano');
    afirmar(str_contains($paquete['planos']['alzado'], 'BANCO DE PRUEBA'), 'alzado del plano');
});

prueba('Conocimiento: extrae y clasifica medidas', function () {
    $medidas = Dimensiones::extraer('Silla alta. Ancho 45 cm. Alto 80 cm. Fondo 40 cm. Asiento 45 cm.');
    afirmar(count($medidas) === 4, 'conteo de medidas');
    afirmar($medidas[0]['valor_mm'] === 450 && $medidas[0]['tipo'] === 'ancho', 'ancho');
    afirmar($medidas[1]['valor_mm'] === 800 && $medidas[1]['tipo'] === 'alto', 'alto');
    afirmar($medidas[2]['valor_mm'] === 400 && $medidas[2]['tipo'] === 'fondo', 'fondo');
    afirmar($medidas[3]['tipo'] === 'otro', 'asiento no debe heredar fondo');
});

prueba('PlanSpec: convierte medidas en borrador editable', function () {
    $filas = [
        ['id' => 1, 'fuente_nombre' => 'Libro de prueba', 'pagina' => 10, 'valor_mm' => 450, 'tipo' => 'ancho', 'contexto' => 'Ancho 45 cm'],
        ['id' => 2, 'fuente_nombre' => 'Libro de prueba', 'pagina' => 10, 'valor_mm' => 800, 'tipo' => 'alto', 'contexto' => 'Alto 80 cm'],
        ['id' => 3, 'fuente_nombre' => 'Libro de prueba', 'pagina' => 10, 'valor_mm' => 400, 'tipo' => 'fondo', 'contexto' => 'Fondo 40 cm'],
    ];
    $definicion = PlanSpec::desdeDimensiones($filas);
    afirmar(count($definicion['piezas']) === 3, 'piezas del borrador');
    $paquete = PlanEngine::calcular($definicion);
    afirmar(count($paquete['paneles']) === 3, 'paneles del borrador');
    afirmar($paquete['corte']['resumen']['tableros'] > 0, 'corte del borrador');
    afirmar($paquete['costos']['costo_directo_mxn'] > 0, 'costo del borrador');
});

prueba('Piezas: agrupa nombre, cantidad y medidas', function () {
    $piezas = AgrupadorPiezas::extraer('2 patas delanteras 44 3,5 3,5');
    afirmar(count($piezas) === 1, 'una pieza');
    afirmar($piezas[0]['nombre'] === 'patas delanteras', 'nombre de pieza');
    afirmar($piezas[0]['largo_mm'] === 440 && $piezas[0]['ancho_mm'] === 35 && $piezas[0]['espesor_mm'] === 35, 'medidas de pieza');
});

prueba('Piezas: respeta cantidades de una lista por líneas', function () {
    $texto = "cantidad\nnombre\nlargo\nancho\nespesor\n2\npatas piecera\n36\n4,5\n4,5\n2\n5\n2\n2\n14\npatas cabecera\n59\n4,5\n4,5\ntravesaños\n80,5\n9,5\n2,5";
    $piezas = AgrupadorPiezas::extraer($texto);
    afirmar($piezas[0]['cantidad'] === 2 && $piezas[0]['nombre'] === 'patas piecera', 'cantidad inicial');
    afirmar($piezas[1]['cantidad'] === 2 && $piezas[1]['nombre'] === 'patas cabecera', 'segunda cantidad');
    afirmar($piezas[2]['cantidad'] === 5, 'tercera cantidad');
});

prueba('Propuestas: consulta libre genera plan de trabajo', function () {
    $p = Propuestas::para('Juguetes para niños', []);
    afirmar($p['titulo'] === 'Juguetes de madera para niños', 'título de propuesta');
    afirmar(count($p['propuestas']) >= 3, 'opciones de propuesta');
    afirmar(count($p['pasos']) >= 4, 'pasos de propuesta');
    afirmar($p['seguridad'] !== [], 'seguridad de propuesta');
});

prueba('Ubicador: asigna posiciones 3D a piezas sin coordenadas', function () {
    $paneles = [
        ['dim' => ['dx' => 400, 'dy' => 18, 'dz' => 200], 'cantidad' => 2, 'posiciones' => []],
        ['dim' => ['dx' => 800, 'dy' => 25, 'dz' => 100], 'cantidad' => 1, 'posiciones' => []],
    ];
    $ubicados = Ubicador::asignar($paneles);
    afirmar(count($ubicados[0]['posiciones']) === 2, 'posiciones por cantidad');
    afirmar(isset($ubicados[1]['posiciones'][0]['x']), 'coordenada x');
    afirmar($ubicados[1]['posiciones'][0]['x'] > 0, 'segunda pieza desplazada');
});

prueba('Ensamble3D: posición de silla y mesa', function () use ($materiales) {
    $spec = Spec::normalizar(['tipo' => 'plantilla', 'plantilla_clave' => 'silla-arquinube']);
    $paneles = Ensamble3D::aplicar('silla-arquinube', Mueble::generar($spec, $materiales));
    afirmar($paneles['aplicado'] === true, 'silla con ensamble');
    afirmar(count($paneles['paneles'][0]['posiciones']) === 2, 'patas posicionadas');

    $specMesa = Spec::normalizar(['tipo' => 'plantilla', 'plantilla_clave' => 'mesa-arquinube']);
    $mesa = Ensamble3D::aplicar('mesa-arquinube', Mueble::generar($specMesa, $materiales));
    afirmar($mesa['aplicado'] === true, 'mesa con ensamble');
    afirmar($mesa['paneles'][0]['dim']['dy'] === 750, 'pata vertical de mesa');
});

prueba('Proveedores IA: cifrado de claves', function () {
    $cifrada = App\Domain\IA\Crypto::cifrar('clave-de-prueba-123456');
    afirmar(str_starts_with($cifrada, 'v2:') || str_starts_with($cifrada, 'v1:'), 'clave cifrada');
    afirmar(App\Domain\IA\Crypto::descifrar($cifrada) === 'clave-de-prueba-123456', 'clave descifrada');
    $vacia = App\Domain\IA\Crypto::cifrar('');
    afirmar(App\Domain\IA\Crypto::descifrar($vacia) === '', 'clave vacía para proveedor sin auth');
});

prueba('Razonamiento: pregunta antes de inventar un juguete', function () {
    $r = Disenador::razonar('Quiero hacer juguetes de madera para niños');
    afirmar(($r['modo'] ?? '') === 'preguntas', 'modo preguntas');
    afirmar(count($r['preguntas']) >= 2, 'preguntas de juguete');

    $completo = Disenador::razonar('Quiero hacer juguetes de madera para niños', null, [
        'tipo_juguete' => 'coche', 'edad' => 4, 'tamano' => 'mediano',
    ]);
    afirmar(($completo['modo'] ?? '') === 'diseno', 'modo diseño después de respuestas');
    afirmar(isset($completo['definicion']['ensamble']['piezas']['rueda']), 'coche con ensamble');
    $paquete = PlanEngine::calcular($completo['definicion']);
    afirmar(count($paquete['paneles']) >= 5, 'coche con partes');
    afirmar($paquete['spec']['ensamble_3d'] === true, 'marca de ensamble 3D');
});

prueba('Razonamiento: petición desconocida pide aprendizaje', function () {
    $r = Disenador::razonar('Quiero un zorblax de madera para el jardín');
    afirmar(($r['modo'] ?? '') === 'aprendizaje', 'modo aprendizaje');
    afirmar($r['temas'] !== [], 'temas faltantes');
    afirmar($r['citas'] === [], 'sin citas inventadas');
});

prueba('Razonamiento: crea cocina y juguete desde una petición', function () {
    $cocina = Disenador::razonar('Quiero una cocina lineal para una pared de 2.4 m');
    afirmar($cocina['tipo'] === 'cocina', 'tipo cocina');
    afirmar(count($cocina['paneles']) >= 5, 'componentes de cocina');
    afirmar(str_contains($cocina['razonamiento'][0], 'cocina'), 'traza de razonamiento');

    $juguete = Disenador::razonar('Un juguete de madera para un niño de 3 años');
    afirmar($juguete['tipo'] === 'juguete', 'tipo juguete');
    afirmar(count($juguete['paneles']) >= 3, 'componentes de juguete');
    afirmar($juguete['definicion']['parametros'][0]['clave'] === 'edad', 'parámetro edad');
    $corteJuguete = PlanEngine::calcular($juguete['definicion']);
    afirmar($corteJuguete['corte']['resumen']['tableros'] === 1, 'juguete en un solo retazo');
    afirmar($corteJuguete['corte']['resumen']['area_tableros_m2'] < 0.5, 'retazo pequeño');
    afirmar($corteJuguete['corte']['tableros'][0]['tipo_stock'] === 'retazo', 'stock de retazo');
});

echo "\n{$total} pruebas, {$fallos} fallos.\n";
exit($fallos === 0 ? 0 : 1);
