<?php

declare(strict_types=1);

namespace App\Domain\Biblioteca;

use App\Domain\Plantillas\Catalogo as Plantillas;

final class Propuestas
{
    /**
     * Convierte la consulta + fragmentos en una propuesta de taller.
     * La propuesta es local y determinista; las citas quedan como respaldo.
     *
     * @param list<array<string,mixed>> $resultados
     * @return array<string,mixed>
     */
    public static function para(string $consulta, array $resultados): array
    {
        $texto = mb_strtolower(trim($consulta));
        $guias = require BASE_PATH . '/config/guia.php';
        $guia = null;
        $mejor = 0;

        $genericas = ['medida', 'medidas', 'dimension', 'dimensión', 'alto', 'ancho', 'fondo', 'espesor', 'ergonomía', 'ergonomia'];
        foreach ($guias as $candidata) {
            foreach (($candidata['claves'] ?? []) as $clave) {
                $clave = mb_strtolower((string) $clave);
                $peso = mb_strlen($clave) - (in_array($clave, $genericas, true) ? 4 : 0);
                if ($clave !== '' && mb_strpos($texto, $clave) !== false && $peso > $mejor) {
                    $guia = $candidata;
                    $mejor = $peso;
                }
            }
        }

        if ($guia === null) {
            $guia = self::generica($texto);
        }

        $plantillas = self::plantillas($guia['plantillas'] ?? []);
        $medidas = [];
        foreach ($plantillas as $p) {
            $medidas[] = $p['nombre'] . ': ' . $p['dimensiones']['ancho_mm'] . ' × ' . $p['dimensiones']['alto_mm'] . ' × ' . $p['dimensiones']['fondo_mm'] . ' mm (referencia)';
        }

        $citas = [];
        foreach (array_slice($resultados, 0, 4) as $r) {
            $citas[] = [
                'documento' => (string) ($r['documento'] ?? 'Fuente'),
                'pagina' => $r['pagina'] ?? null,
                'texto' => mb_substr((string) ($r['texto'] ?? ''), 0, 300),
            ];
        }

        return [
            'titulo' => (string) $guia['titulo'],
            'categoria' => (string) ($guia['categoria'] ?? 'Taller'),
            'intro' => (string) $guia['intro'],
            'respuesta' => 'Propuesta: ' . $guia['titulo'] . '. ' . $guia['intro'] . ' Abajo tienes pasos, materiales y planos recomendados; las citas son el respaldo.',
            'propuestas' => array_values($guia['propuestas'] ?? []),
            'materiales' => array_values($guia['materiales'] ?? []),
            'herramientas' => array_values($guia['herramientas'] ?? []),
            'pasos' => array_values($guia['pasos'] ?? []),
            'seguridad' => array_values($guia['seguridad'] ?? []),
            'medidas' => $medidas,
            'plantillas' => $plantillas,
            'citas' => $citas,
        ];
    }

    /**
     * @param list<string> $claves
     * @return list<array{clave:string,nombre:string,categoria:string,fuente:string,dimensiones:array<string,int>}>
     */
    private static function plantillas(array $claves): array
    {
        $catalogo = Plantillas::listar();
        $salida = [];
        foreach ($claves as $clave) {
            if (!isset($catalogo[$clave])) {
                continue;
            }
            $p = $catalogo[$clave];
            $salida[] = [
                'clave' => (string) $clave,
                'nombre' => (string) $p['nombre'],
                'categoria' => (string) ($p['categoria'] ?? ''),
                'fuente' => (string) ($p['fuente'] ?? ''),
                'dimensiones' => [
                    'ancho_mm' => (int) $p['dimensiones']['ancho_mm'],
                    'alto_mm' => (int) $p['dimensiones']['alto_mm'],
                    'fondo_mm' => (int) $p['dimensiones']['fondo_mm'],
                ],
            ];
        }
        return $salida;
    }

    /** @return array<string,mixed> */
    private static function generica(string $consulta): array
    {
        return [
            'titulo' => 'Propuesta de trabajo para «' . mb_substr($consulta, 0, 60) . '»',
            'categoria' => 'Taller',
            'intro' => 'No tengo una guía específica para esa consulta, pero puedo ordenarte el trabajo: define el uso, mide, elige material, prueba un plano y construye por etapas.',
            'propuestas' => [
                ['nombre' => 'Definir el mueble y su uso', 'descripcion' => 'Qué se guarda o se apoya, quién lo usa y dónde va.', 'dificultad' => 'Principiante'],
                ['nombre' => 'Medir y hacer un boceto', 'descripcion' => 'Ancho, alto, fondo, obstáculos y holguras.', 'dificultad' => 'Principiante'],
                ['nombre' => 'Probar un plano editable', 'descripcion' => 'Usa una plantilla o crea un plano con parámetros.', 'dificultad' => 'Principiante'],
            ],
            'materiales' => ['Cinta métrica', 'Lápiz', 'Madera o tablero', 'Tornillos', 'Cola', 'Lijas'],
            'herramientas' => ['Sierra', 'Taladro', 'Escuadra', 'Lijadora'],
            'pasos' => ['Define uso y medidas generales.', 'Elige material y espesor.', 'Haz un despiece y comprueba cortes.', 'Prueba en seco y arma.', 'Lija, acaba y revisa estabilidad.'],
            'seguridad' => ['Protección ocular y auditiva.', 'Sujeta las piezas al cortar.', 'Ventila al aplicar acabados.'],
            'plantillas' => [],
        ];
    }
}
