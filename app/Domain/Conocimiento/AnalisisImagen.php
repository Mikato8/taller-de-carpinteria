<?php

declare(strict_types=1);

namespace App\Domain\Conocimiento;

use App\Domain\Biblioteca\Asistente;
use App\Domain\Plantillas\Catalogo as Plantillas;

final class AnalisisImagen
{
    private const TIPOS = [
        'Asientos' => ['silla', 'sillón', 'sillon', 'asiento', 'banco', 'banqueta', 'taburete'],
        'Mesas' => ['mesa', 'escritorio', 'mesa de centro', 'comedor', 'tocador'],
        'Camas' => ['cama', 'cabecera', 'litera', 'cucheta'],
        'Almacenaje' => ['ropero', 'clóset', 'closet', 'armario', 'estante', 'librero', 'alacena', 'cajón'],
        'Cocina' => ['cocina', 'barra', 'alacena', 'despensa'],
        'Infantil' => ['infantil', 'niño', 'niña', 'torre', 'silla alta'],
    ];

    /**
     * Analiza el texto OCR + pregunta y devuelve propuestas con citas.
     *
     * @param array<string,mixed> $imagen
     * @return array<string,mixed>
     */
    public static function analizar(int $usuarioId, string $pregunta, string $ocr, array $imagen = []): array
    {
        $ocr = trim($ocr);
        $pregunta = trim($pregunta);
        if (mb_strlen($ocr) < 10) {
            throw new \InvalidArgumentException('No pude leer texto suficiente en la imagen. Prueba una captura más nítida o escribe la pregunta.');
        }

        $texto = mb_strtolower($pregunta . ' ' . $ocr);
        $tipo = 'Mueble';
        foreach (self::TIPOS as $categoria => $palabras) {
            foreach ($palabras as $palabra) {
                if (mb_strpos($texto, $palabra) !== false) {
                    $tipo = $categoria;
                    break 2;
                }
            }
        }

        $dimensiones = self::dimensiones($ocr);
        $consulta = mb_substr(trim($pregunta . ' ' . (preg_replace('/\s+/', ' ', $ocr) ?? '')), 0, 480);
        $paquete = Asistente::consultar($usuarioId, $consulta);
        $resultados = array_slice($paquete['resultados'] ?? [], 0, 6);
        $propuestas = self::propuestas($tipo, $texto);
        $faltantes = self::faltantes($dimensiones, $tipo);

        $partes = [];
        $partes[] = 'Detecté un mueble tipo «' . $tipo . '».';
        if ($dimensiones !== []) {
            $valores = array_map(static fn (array $d): string => $d['valor_mm'] . ' mm' . ($d['tipo'] !== 'otro' ? ' (' . $d['tipo'] . ')' : ''), array_slice($dimensiones, 0, 6));
            $partes[] = 'Medidas leídas: ' . implode(', ', $valores) . '.';
        } else {
            $partes[] = 'No pude aislar medidas numéricas claras.';
        }
        if ($propuestas !== []) {
            $partes[] = 'Propuestas para revisar: ' . implode(', ', array_column($propuestas, 'nombre')) . '.';
        }
        $partes[] = 'Revisa las citas de los libros antes de decidir; el OCR puede confundir números.';

        return [
            'tipo' => $tipo,
            'medidas' => $dimensiones,
            'propuestas' => $propuestas,
            'faltantes' => $faltantes,
            'respuesta' => implode(' ', $partes),
            'ocr' => mb_substr($ocr, 0, 2500),
            'evento_id' => $paquete['evento_id'] ?? null,
            'resultados' => array_map(static fn (array $r): array => [
                'documento' => (string) ($r['documento'] ?? 'Fuente'),
                'pagina' => $r['pagina'] ?? null,
                'texto' => (string) ($r['texto'] ?? ''),
            ], $resultados),
            'imagen' => $imagen,
        ];
    }

    /** @return list<array{valor_mm:int,tipo:string,unidad:string,confianza:float}> */
    private static function dimensiones(string $ocr): array
    {
        $vistas = [];
        $salida = [];
        foreach (Dimensiones::extraer($ocr) as $d) {
            $clave = $d['tipo'] . '|' . $d['valor_mm'];
            if (isset($vistas[$clave])) {
                continue;
            }
            $vistas[$clave] = true;
            $salida[] = [
                'valor_mm' => (int) $d['valor_mm'],
                'tipo' => (string) $d['tipo'],
                'unidad' => (string) $d['unidad'],
                'confianza' => (float) $d['confianza'],
            ];
            if (count($salida) >= 12) {
                break;
            }
        }
        return $salida;
    }

    /** @return list<array{clave:string,nombre:string,categoria:string,fuente:string,dimensiones:array<string,int>,motivo:string}> */
    private static function propuestas(string $tipo, string $texto): array
    {
        $salida = [];
        foreach (Plantillas::listar() as $clave => $p) {
            $categoria = (string) ($p['categoria'] ?? '');
            $nombre = (string) ($p['nombre'] ?? '');
            $coincide = $categoria === $tipo || mb_strpos($texto, mb_strtolower($nombre)) !== false;
            if ($coincide) {
                $salida[] = [
                    'clave' => (string) $clave,
                    'nombre' => $nombre,
                    'categoria' => $categoria,
                    'fuente' => (string) ($p['fuente'] ?? ''),
                    'dimensiones' => [
                        'ancho_mm' => (int) $p['dimensiones']['ancho_mm'],
                        'alto_mm' => (int) $p['dimensiones']['alto_mm'],
                        'fondo_mm' => (int) $p['dimensiones']['fondo_mm'],
                    ],
                    'motivo' => $categoria === $tipo ? 'Misma categoría que la imagen' : 'Nombre mencionado en la imagen',
                ];
            }
            if (count($salida) >= 3) {
                break;
            }
        }
        return $salida;
    }

    /** @param list<array<string,mixed>> $dimensiones @return list<string> */
    private static function faltantes(array $dimensiones, string $tipo): array
    {
        $tipos = array_column($dimensiones, 'tipo');
        $faltan = [];
        foreach (['ancho', 'alto', 'fondo'] as $medida) {
            if (!in_array($medida, $tipos, true)) {
                $faltan[] = 'Falta confirmar ' . $medida . ' en mm.';
            }
        }
        $faltan[] = 'Indica uso, material y si lleva puertas, cajones o entrepaños.';
        if ($tipo === 'Infantil') {
            $faltan[] = 'Para muebles infantiles, revisa estabilidad y supervisión adulta.';
        }
        return $faltan;
    }
}
