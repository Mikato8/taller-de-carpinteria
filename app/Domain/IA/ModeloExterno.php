<?php

declare(strict_types=1);

namespace App\Domain\IA;

use Throwable;

/**
 * Refuerzo opcional de razonamiento con un proveedor externo gratuito.
 * Solo explica, cuestiona y propone comprobaciones; nunca cambia el plan.
 */
final class ModeloExterno
{
    /** @param array<string,mixed> $resultado @return array<string,mixed> */
    public static function enriquecer(int $usuarioId, array $resultado): array
    {
        $proveedor = self::proveedor($usuarioId);
        if ($proveedor === null) {
            return $resultado;
        }
        $piezas = [];
        foreach (array_slice((array) ($resultado['paneles'] ?? []), 0, 12) as $p) {
            $piezas[] = '- ' . $p['etiqueta'] . ': ' . $p['cantidad'] . ' × ' . $p['largo_mm'] . '×' . $p['ancho_mm'] . '×' . $p['espesor_mm'] . ' mm';
        }
        $prompt = "Eres un maestro carpintero que revisa el razonamiento de otro diseñador. "
            . "La aplicación YA calculó y validó este plan; no cambies medidas, piezas, costos ni pasos. "
            . "Tu trabajo es fortalecer el razonamiento: explica por qué la descomposición tiene sentido, "
            . "señala 3 supuestos que deben confirmarse, 3 riesgos de taller y 3 comprobaciones antes de cortar. "
            . "Responde en español, máximo 160 palabras, sin tablas.\n\n"
            . 'Petición: ' . mb_substr((string) ($resultado['peticion'] ?? ''), 0, 600) . "\n"
            . 'Resultado: ' . (string) ($resultado['titulo'] ?? '') . "\n"
            . 'Razonamiento local: ' . implode(' ', array_slice((array) ($resultado['razonamiento'] ?? []), 0, 8)) . "\n"
            . "Piezas:\n" . implode("\n", $piezas);
        try {
            $texto = ProveedorIA::llamar((string) $proveedor['proveedor'], (string) $proveedor['clave'], (string) $proveedor['modelo'], $prompt, isset($proveedor['base_url']) ? (string) $proveedor['base_url'] : null);
            $resultado['explicacion_externa'] = $texto;
            $resultado['proveedor_externo'] = (string) $proveedor['nombre'];
            $resultado['modelo_externo'] = (string) $proveedor['modelo'];
            if (($resultado['explicacion'] ?? null) === null) {
                $resultado['explicacion'] = $texto;
            }
        } catch (Throwable $e) {
            $resultado['externo_error'] = 'No se pudo consultar el proveedor externo: ' . mb_substr($e->getMessage(), 0, 160);
        }
        return $resultado;
    }

    /** @param array<string,mixed> $resultado @return array<string,mixed> */
    public static function orientar(int $usuarioId, array $resultado): array
    {
        $proveedor = self::proveedor($usuarioId);
        if ($proveedor === null) {
            return $resultado;
        }
        $prompt = "Eres un maestro carpintero. La aplicación no tiene conocimiento suficiente para este objeto. "
            . "No inventes medidas exactas ni certificaciones. Ayuda a razonar el camino: "
            . "define qué datos faltan, qué estructura o uniones habría que investigar, qué libros o manuales buscar "
            . "y qué riesgos revisar. Responde en español, máximo 180 palabras, con pasos concretos.\n\n"
            . 'Petición: ' . mb_substr((string) ($resultado['peticion'] ?? ''), 0, 600) . "\n"
            . 'Objeto: ' . (string) ($resultado['brief']['objeto'] ?? '') . "\n"
            . 'Temas faltantes: ' . implode(', ', (array) ($resultado['temas'] ?? []));
        try {
            $resultado['orientacion_externa'] = ProveedorIA::llamar(
                (string) $proveedor['proveedor'],
                (string) $proveedor['clave'],
                (string) $proveedor['modelo'],
                $prompt,
                isset($proveedor['base_url']) ? (string) $proveedor['base_url'] : null
            );
            $resultado['proveedor_externo'] = (string) $proveedor['nombre'];
            $resultado['modelo_externo'] = (string) $proveedor['modelo'];
        } catch (Throwable $e) {
            $resultado['externo_error'] = 'No se pudo consultar el proveedor externo: ' . mb_substr($e->getMessage(), 0, 160);
        }
        return $resultado;
    }

    /** @return array<string,mixed>|null */
    private static function proveedor(int $usuarioId): ?array
    {
        if ($usuarioId <= 0) {
            return null;
        }
        try {
            return ProveedorIA::activo($usuarioId);
        } catch (Throwable $e) {
            return null;
        }
    }
}
