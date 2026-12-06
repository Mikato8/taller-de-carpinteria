<?php

declare(strict_types=1);

namespace App\Domain\Biblioteca;

final class Fragmentador
{
    /**
     * Divide texto en fragmentos con traslape para que el RAG no corte ideas.
     *
     * @return list<string>
     */
    public static function fragmentar(string $texto, int $max = 1200, int $traslape = 150): array
    {
        $texto = Extractor::limpiar($texto);
        if ($texto === '') {
            return [];
        }

        $max = max(300, $max);
        $traslape = max(0, min($traslape, (int) ($max / 2)));

        $fragmentos = [];
        $actual = '';
        foreach ((array) preg_split('/\n{2,}/u', $texto) as $parrafo) {
            foreach (self::oraciones((string) $parrafo) as $oracion) {
                if (mb_strlen($oracion) > $max) {
                    foreach (self::porPalabras($oracion, $max, $traslape) as $parte) {
                        if ($actual !== '') {
                            $fragmentos[] = trim($actual);
                        }
                        $fragmentos[] = $parte;
                        $actual = '';
                    }
                    continue;
                }

                if ($actual !== '' && mb_strlen($actual) + mb_strlen($oracion) + 1 > $max) {
                    $fragmentos[] = trim($actual);
                    $actual = mb_substr($actual, max(0, mb_strlen($actual) - $traslape));
                }
                $actual .= ($actual === '' ? '' : "\n") . $oracion;
            }
        }
        if (trim($actual) !== '') {
            $fragmentos[] = trim($actual);
        }

        return array_values(array_filter($fragmentos, static fn (string $f): bool => $f !== ''));
    }

    /** @return list<string> */
    private static function oraciones(string $parrafo): array
    {
        $partes = preg_split('/(?<=[.!?])\s+/u', trim($parrafo));
        if (!is_array($partes)) {
            return [$parrafo];
        }
        return array_values(array_filter(array_map('trim', $partes), static fn (string $p): bool => $p !== ''));
    }

    /** @return list<string> */
    private static function porPalabras(string $texto, int $max, int $traslape): array
    {
        $palabras = preg_split('/\s+/u', $texto) ?: [];
        $partes = [];
        $actual = '';
        foreach ($palabras as $palabra) {
            if ($actual !== '' && mb_strlen($actual) + mb_strlen($palabra) + 1 > $max) {
                $partes[] = trim($actual);
                $actual = mb_substr($actual, max(0, mb_strlen($actual) - $traslape));
            }
            $actual .= ($actual === '' ? '' : ' ') . $palabra;
        }
        if (trim($actual) !== '') {
            $partes[] = trim($actual);
        }
        return $partes;
    }
}
