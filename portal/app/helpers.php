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

if (!function_exists('seo_indexable')) {
    function seo_indexable(): bool
    {
        $valor = \TallerAbierto\Core\Env::get('SEO_INDEXABLE', 'false');
        return in_array(strtolower((string) $valor), ['1', 'true', 'si', 'sí', 'on'], true);
    }
}

if (!function_exists('canonical_url')) {
    function canonical_url(string $ruta): string
    {
        $base = rtrim((string) \TallerAbierto\Core\Env::get('APP_URL', 'https://tallerabierto.mx'), '/');
        $ruta = '/' . ltrim($ruta, '/');
        if ($ruta === '/') {
            return $base . '/';
        }
        return $base . $ruta;
    }
}

if (!function_exists('json_ld')) {
    function json_ld(array $datos): string
    {
        $payload = array_is_list($datos) ? ['@context' => 'https://schema.org', '@graph' => $datos] : $datos;
        return '<script type="application/ld+json">' . json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . '</script>';
    }
}
