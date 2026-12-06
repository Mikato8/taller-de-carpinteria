<?php
declare(strict_types=1);

$host = 'localhost';
$db   = 'u771496034_carpinteria';
$user = 'u771496034_carpinteria';
$pass = getenv('DB_PASS') ?: '';
$base = '/tmp/ta/database';

$pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);

$sql = (string) file_get_contents($base . '/schema.sql');
$sentencias = [];
$buffer = '';
foreach (explode("\n", $sql) as $linea) {
    $limpia = trim($linea);
    if ($limpia === '' || str_starts_with($limpia, '--')) {
        continue;
    }
    $buffer .= $linea . "\n";
    if (str_ends_with($limpia, ';')) {
        $sentencias[] = rtrim(trim($buffer), ';');
        $buffer = '';
    }
}

$errores = 0;
foreach ($sentencias as $i => $s) {
    try {
        $pdo->exec($s);
    } catch (Throwable $e) {
        $errores++;
        echo "DDL FALLO #$i: " . substr(preg_replace('/\s+/', ' ', $s), 0, 90) . " :: " . $e->getMessage() . "\n";
    }
}
echo "DDL: " . count($sentencias) . " sentencias, $errores errores\n";
echo "Tablas: " . count($pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN)) . "\n";

function check(string $nombre, callable $fn): void {
    global $pdo;
    try { $fn($pdo); echo "PASS $nombre\n"; }
    catch (Throwable $e) { echo "FAIL $nombre :: " . $e->getMessage() . "\n"; }
}

$jsonSpec = json_encode(['tipo' => 'closet', 'ancho_mm' => 1800, 'alto_mm' => 2200, 'fondo_mm' => 600], JSON_UNESCAPED_UNICODE);

check('insert usuario + uuid default', function (PDO $p) {
    $p->exec("INSERT INTO usuarios (nombre, correo, password_hash, ciudad, estado_geo) VALUES ('Ana Pérez', 'ana@example.mx', 'x', 'Guadalajara', 'Jalisco')");
});
check('check rol rechaza', function (PDO $p) {
    try { $p->exec("INSERT INTO usuarios (nombre, correo, password_hash, rol) VALUES ('B', 'b@x.mx', 'x', 'superroot')"); throw new RuntimeException('aceptó rol inválido'); }
    catch (PDOException $e) { if (str_contains($e->getMessage(), 'aceptó')) throw $e; }
});
check('insert taller', fn(PDO $p) => $p->exec("INSERT INTO talleres (usuario_id, nombre, slug) VALUES (1, 'Taller Ana', 'taller-ana')"));
check('insert proyecto con json', function (PDO $p) use ($jsonSpec) {
    $st = $p->prepare("INSERT INTO proyectos (usuario_id, nombre, espacio_json) VALUES (1, 'Recámara', :j)");
    $st->execute([':j' => '{"ancho_mm":1800,"alto_mm":2200,"fondo_mm":600,"obstaculos":[]}']);
});
check('insert diseno con spec', function (PDO $p) use ($jsonSpec) {
    $st = $p->prepare("INSERT INTO disenos (proyecto_id, usuario_id, nombre, tipo_mueble, spec_json) VALUES (1, 1, 'Clóset principal', 'closet', :j)");
    $st->execute([':j' => $jsonSpec]);
});
check('insert plantilla', function (PDO $p) {
    $p->exec("INSERT INTO plantillas (clave, nombre, tipo_mueble, parametros_json) VALUES ('closet', 'Clóset de puertas', 'closet', '{\"ancho_mm\":{\"min\":400,\"max\":3600}}')");
});
check('insert version', function (PDO $p) use ($jsonSpec) {
    $st = $p->prepare("INSERT INTO diseno_versiones (diseno_id, version, spec_json, paneles_json, kernel_version, hash, motivo) VALUES (1, 1, :s, '[]', '1.0.0', :h, 'manual')");
    $st->execute([':s' => $jsonSpec, ':h' => str_repeat('a', 64)]);
});
check('insert material + precio', function (PDO $p) {
    $p->exec("INSERT INTO materiales (sku, nombre, categoria, espesor_mm, largo_mm, ancho_mm, precio_m2_mxn, declara_emision_formaldehido, norma_referencia_emision) VALUES ('mdf-18-blanco', 'MDF 18 mm blanco', 'tablero_fibra', 18, 2440, 1220, 352.70, 1, 'PROY-NOM-203-SE-2020')");
    $p->exec("INSERT INTO material_precios (material_id, precio_mxn, vigente_desde, fuente) VALUES (1, 352.70, '2026-11-28', 'Ficha proveedor')");
});
check('insert acabado', fn(PDO $p) => $p->exec("INSERT INTO acabados (clave, nombre, tipo, base, apto_infantil) VALUES ('barniz-agua', 'Barniz base agua', 'barniz', 'agua', 1)"));
check('insert herraje', fn(PDO $p) => $p->exec("INSERT INTO herrajes (sku, nombre, categoria, precio_mxn) VALUES ('bisagra-35', 'Bisagra 35 mm', 'bisagra', 38.00)"));
check('insert union', fn(PDO $p) => $p->exec("INSERT INTO uniones (clave, nombre, tipo, tiempo_min, costo_mxn, parametros_json) VALUES ('minifix-15', 'Minifix 15 mm', 'minifix', 4.5, 18.00, '{\"diametro_mm\":15}')"));
check('insert norma', function (PDO $p) {
    $p->exec("INSERT INTO normas (clave, titulo, tipo, dependencia, ambito, anio, estado, fecha_dof, vigente_desde, confianza, url_oficial, resumen_llano, requisitos_json, revisado_en) VALUES ('NOM-117-SCFI-2005', 'Prácticas comerciales - Elementos normativos para la comercialización de muebles de línea y sobre medida', 'NOM', 'SE', 'producto', 2005, 'vigente', '2006-01-17', '2006-03-18', 'confirmado', 'https://platiica.economia.gob.mx/normalizacion/nom-117-scfi-2005/', 'Regula la información comercial del mueble.', '[{\"requisito\":\"Presupuesto y garantía por escrito\"}]', '2026-12-06')");
});
check('check estado norma rechaza', function (PDO $p) {
    try { $p->exec("INSERT INTO normas (clave, titulo, estado) VALUES ('X-1', 'X', 'tal vez')"); throw new RuntimeException('aceptó estado inválido'); }
    catch (PDOException $e) { if (str_contains($e->getMessage(), 'aceptó')) throw $e; }
});
check('insert regla con fk norma', fn(PDO $p) => $p->exec("INSERT INTO reglas (clave, ambito, titulo, cuando_json, mensaje, norma_id) VALUES ('vuelco', 'diseno', 'Vuelco', '{\"todo\":[{\"campo\":\"alto_total_mm\",\"op\":\">\",\"valor\":1200}]}', 'Ancla el mueble.', 1)"));
check('insert plan corte', fn(PDO $p) => $p->exec("INSERT INTO planes_corte (version_id, tableros, area_piezas_m2, area_tableros_m2, desperdicio_pct, detalle_json) VALUES (1, 3, 6.84, 8.93, 23.40, '{\"tableros\":[]}')"));
check('insert pieza', fn(PDO $p) => $p->exec("INSERT INTO piezas (version_id, etiqueta, largo_mm, ancho_mm, espesor_mm, material_sku) VALUES (1, 'costado_izq', 2200, 600, 18, 'mdf-18-blanco')"));
check('insert costo', fn(PDO $p) => $p->exec("INSERT INTO costos (version_id, material_mxn, costo_directo_mxn, precio_sin_iva_mxn, precio_con_iva_mxn, utilidad_mxn) VALUES (1, 3149.61, 8853.07, 13620.11, 15799.33, 4767.04)"));
check('insert paso', fn(PDO $p) => $p->exec("INSERT INTO pasos_ensamble (version_id, orden, titulo, minutos) VALUES (1, 1, 'Unir base', 8)"));
check('insert corpus + fulltext', function (PDO $p) {
    $p->exec("INSERT INTO corpus_ia (tipo, titulo, texto, url) VALUES ('norma', 'NOM-203 formaldehído', 'Los tableros de partículas deben limitar la emisión de formaldehído y declarar su clase.', '/normas/NOM-203-SCFI-2016')");
    $r = $p->query("SELECT id FROM corpus_ia WHERE MATCH(titulo, texto) AGAINST ('formaldehído' IN NATURAL LANGUAGE MODE)")->fetchAll();
    if (count($r) === 0) throw new RuntimeException('fulltext no encontró nada');
});
check('json_extract', function (PDO $p) {
    $v = $p->query("SELECT JSON_UNQUOTE(JSON_EXTRACT(spec_json, '$.tipo')) FROM disenos WHERE id = 1")->fetchColumn();
    if ($v !== 'closet') throw new RuntimeException("valor=$v");
});
check('fk cascade proyecto->diseno', function (PDO $p) {
    $p->exec("INSERT INTO proyectos (usuario_id, nombre) VALUES (1, 'Temporal')");
    $pid = (int) $p->lastInsertId();
    $p->exec("INSERT INTO disenos (proyecto_id, usuario_id, nombre, tipo_mueble, spec_json) VALUES ($pid, 1, 'T', 'librero', '{}')");
    $p->exec("DELETE FROM proyectos WHERE id = $pid");
    $n = (int) $p->query("SELECT COUNT(*) FROM disenos WHERE proyecto_id = $pid")->fetchColumn();
    if ($n !== 0) throw new RuntimeException('no cascó');
});
check('material borrado conserva sku historico', function (PDO $p) {
    $p->exec("DELETE FROM materiales WHERE id = 1");
    $fila = $p->query("SELECT material_id, material_sku FROM piezas WHERE version_id = 1")->fetch();
    if ($fila['material_id'] !== null) throw new RuntimeException('material_id debía quedar NULL');
    if ($fila['material_sku'] !== 'mdf-18-blanco') throw new RuntimeException('se perdió el sku histórico');
});

// Limpieza total: la base queda como estaba (vacía).
$pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
foreach ($pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $tabla) {
    $pdo->exec("DROP TABLE IF EXISTS `$tabla`");
}
$pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
echo "Tablas restantes: " . json_encode($pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN)) . "\n";
