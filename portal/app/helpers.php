<?php
declare(strict_types=1);

if (!function_exists('e')) {
    function e(?string $valor): string
    {
        return htmlspecialchars((string) $valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('precio')) {
    function precio(?int $centavos, ?string $nota = null): string
    {
        if ($centavos === null || $centavos <= 0) {
            return 'A cotizar';
        }
        $formato = '$' . number_format($centavos / 100, 0, '.', ',');
        return $nota ? $formato . ' · ' . $nota : $formato;
    }
}

if (!function_exists('asset')) {
    function asset(string $ruta): string
    {
        return '/assets/' . ltrim($ruta, '/') . '?v=20261211';
    }
}

if (!function_exists('estrellas')) {
    function estrellas(float $rating): string
    {
        $llenas = max(0, min(5, (int) round($rating)));
        return str_repeat('★', $llenas) . str_repeat('☆', 5 - $llenas);
    }
}
