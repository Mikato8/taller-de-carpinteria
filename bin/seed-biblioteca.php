<?php

declare(strict_types=1);

/**
 * Conocimiento global de TallerAbierto para el RAG local.
 * Idempotente: usa hash por entrada. No requiere internet ni modelo externo.
 */

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Database;

$entradas = [
    [
        'clave' => 'seguridad-taller',
        'tipo' => 'norma',
        'titulo' => 'Seguridad en el taller y equipo de protección',
        'texto' => 'La NOM-017-STPS-2024 regula el equipo de protección personal en el trabajo. En un taller de madera: lentes contra viruta, respirador para polvo de MDF/aglomerado, guantes al mover tableros, calzado cerrado y protección auditiva al usar escuadradora o router. Mantén guardas y cuchillo divisor en la sierra; usa empujadores para piezas cortas. La norma no certifica tu mueble ni tu taller: es una referencia de seguridad. Ventila y usa extracción de polvo; el aserrín fino es inflamable.',
    ],
    [
        'clave' => 'formaldehido-tableros',
        'tipo' => 'norma',
        'titulo' => 'Formaldehído en tableros de madera',
        'texto' => 'El PROY-NOM-203-SE-2020 (en proyecto, no publicado como NOM vigente) trata las emisiones de formaldehído en tableros. Las clases E0, E1 y E2 indican emisiones decrecientes; “sin declarar” significa que el proveedor no documentó la clase. Para interiores y muebles infantiles prefiere tableros con clase declarada y evidencia del fabricante. Ventila el taller y la habitación; sella cantos y superficies. No afirmes que un tablero “cumple la norma” si no tienes el certificado del fabricante.',
    ],
    [
        'clave' => 'volcado-muebles',
        'tipo' => 'norma',
        'titulo' => 'Riesgo de volcado y anclaje a muro',
        'texto' => 'Los muebles altos y estrechos pueden volcarse. Como referencia técnica internacional se usan ASTM F2057 y EN 14749; en México no hay una NOM específica de volcado para muebles de madera. Regla práctica: si el mueble mide más de 1200 mm de alto o su fondo es menor a 550 mm, ancla la parte superior a un muro firme con dos escuadras y taquetes. No cargues los entrepaños superiores con objetos pesados. El anclaje es obligatorio en el plan de ensamble, no un accesorio opcional.',
    ],
    [
        'clave' => 'corte-tableros',
        'tipo' => 'guia',
        'titulo' => 'Corte de tableros: kerf, orilla y veta',
        'texto' => 'El kerf es el ancho que pierde la sierra al cortar; en escuadradora suele ser 3.2 mm. La orilla es el recorte de limpieza, típicamente 10 mm por lado. Al calcular piezas suma kerf y orilla; no midas solo la medida nominal. Respeta la veta: en MDF y aglomerado la veta es decorativa, pero en triplay y madera sólida afecta resistencia y acabado. Corta primero las piezas grandes y usa los sobrantes para las pequeñas. Marca la cara vista y mantén la misma referencia en todos los cortes.',
    ],
    [
        'clave' => 'uniones-minifix',
        'tipo' => 'guia',
        'titulo' => 'Uniones desarmables: minifix, tarugo y tornillo',
        'texto' => 'El minifix une un costado con un entrepaño o base: el cuerpo va en el canto con broca de 15 mm y el perno en la cara con broca de 5 mm; el barreno del perno queda a 32 mm del borde. El tarugo de 8 x 30 mm se usa con pegamento para uniones fijas; broca de 8 mm y 30 mm de profundidad. El tornillo 4 x 50 mm refuerza desde dentro. Para bisagras de puerta usa broca de 35 mm y respeta la copa. Haz un pretaladro y prueba en un sobrante antes de armar; la madera aglomerada se barrena con broca para madera y poca presión.',
    ],
    [
        'clave' => 'materiales-tableros',
        'tipo' => 'material',
        'titulo' => 'MDF, aglomerado, triplay y madera sólida',
        'texto' => 'El MDF es fibra de madera prensada: denso, estable, buena para pintar y rutear; pesa más y no le gusta la humedad. El aglomerado es más económico y ligero, pero sus cantos se despostillan y resiste menos los tornillos. El triplay tiene capas cruzadas: más resistente y estable, adecuado para estructuras y fondos. La melamina es un tablero con recubrimiento decorativo; revisa que los cantos queden sellados. La madera sólida se mueve con la humedad: deja holgura y sella todas las caras. Para un mueble de baño o cocina, evita MDF/aglomerado sin protección y usa triplay marino o sellado.',
    ],
    [
        'clave' => 'acabados-barniz',
        'tipo' => 'acabado',
        'titulo' => 'Barnices, lacas y acabados para principiantes',
        'texto' => 'Antes de barnizar: lija 120, luego 220 y limpia el polvo. El barniz al agua es de baja emisión, seca rápido y no amarillea; el de solvente es más resistente pero requiere ventilación y respirador. La laca nitrocelulósica da acabado brillante y se aplica en capas finas; la laca poliuretánica es más duradera. Aplica 2 o 3 capas finas, lijando suave entre capas. En muebles infantiles evita pinturas con plomo y usa productos aptos para juguetes. Sella los cantos del tablero: es donde más entra la humedad.',
    ],
    [
        'clave' => 'herramientas-basicas',
        'tipo' => 'herramienta',
        'titulo' => 'Herramientas básicas para fabricar un mueble',
        'texto' => 'Para un mueble de tablero necesitas: escuadradora o sierra circular con guía, taladro con brocas de 3, 4, 5, 8 y 15 mm, broca Forstner de 35 mm para bisagras, desarmador, prensas o sargentos, escuadra, lápiz, flexómetro y lijadora. Para el acabado: brocha o pistola, lija 120/220 y paño. Para la seguridad: lentes, respirador, guantes y protección auditiva. No improvises guías con la mano cerca de la sierra; usa empujadores y topes. Una prensa barata y una guía recta valen más que muchas herramientas sin control.',
    ],
    [
        'clave' => 'costos-margen',
        'tipo' => 'guia',
        'titulo' => 'Cómo calcular el costo y el precio de venta',
        'texto' => 'Costo directo = tableros comprados + cantos + herrajes + mano de obra + consumibles + instalación + traslado. La merma del corte también cuesta: usa el área comprada, no solo el área de las piezas. La mano de obra se calcula con las horas reales del despiece y ensamble, no con una corazonada. El precio sin IVA se obtiene dividiendo el costo directo entre (1 − margen); con margen de 35 %, precio = costo / 0.65. Suma IVA 16 % para el precio final. Para saber si es viable, compara el precio con lo que cobra el mercado local y revisa cuánto queda después de impuestos, garantía e instalación.',
    ],
    [
        'clave' => 'ergonomia-medidas',
        'tipo' => 'guia',
        'titulo' => 'Medidas ergonómicas para muebles de casa',
        'texto' => 'Escritorio: alto 720 a 750 mm, fondo 600 mm y espacio libre para las piernas. Barra de colgar: 1700 a 1900 mm según la persona. Entrepaños: no cargues el entrepaño más alto por arriba de 1800 mm si el usuario mide 1.70 m; deja los objetos pesados abajo. Clóset: fondo 600 mm para ropa en percha y 350 a 400 mm para ropa doblada. Librero: fondo 300 mm y entrepaños cada 350 a 400 mm; refuerza si el claro supera 800 mm. Puertas: deja 2 mm de holgura por lado y 3 mm arriba/abajo para que no rocen.',
    ],
];

$pdo = Database::pdo();
$insertar = $pdo->prepare(
    "INSERT INTO corpus_ia (tipo, titulo, texto, fuente_nombre, hash, activo, tokens)
     VALUES (?, ?, ?, 'Base TallerAbierto', ?, 1, ?)"
);
$existe = $pdo->prepare('SELECT id FROM corpus_ia WHERE hash = ? LIMIT 1');

$nuevos = 0;
$existentes = 0;
$pdo->beginTransaction();
try {
    foreach ($entradas as $entrada) {
        $hash = hash('sha256', 'seed|' . $entrada['clave']);
        $existe->execute([$hash]);
        if ($existe->fetch()) {
            $existentes++;
            continue;
        }
        $insertar->execute([
            $entrada['tipo'],
            $entrada['titulo'],
            $entrada['texto'],
            $hash,
            (int) ceil(mb_strlen($entrada['texto']) / 4),
        ]);
        $nuevos++;
    }
    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, 'Error en biblioteca: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}

echo "Biblioteca: {$nuevos} entradas nuevas, {$existentes} ya existían." . PHP_EOL;
