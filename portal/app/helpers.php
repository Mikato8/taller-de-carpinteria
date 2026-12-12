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
        $ruta = ltrim($ruta, '/');
        $archivo = __DIR__ . '/../public/assets/' . $ruta;
        $version = is_file($archivo) ? (string) filemtime($archivo) : '1';
        return '/assets/' . $ruta . '?v=' . $version;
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

if (!function_exists('iniciales')) {
    function iniciales(?string $nombre): string
    {
        $partes = preg_split('/\s+/u', trim((string) $nombre)) ?: [];
        $letras = '';
        foreach ($partes as $parte) {
            if ($parte === '') continue;
            $letras .= mb_strtoupper(mb_substr($parte, 0, 1));
            if (mb_strlen($letras) >= 2) break;
        }
        return $letras !== '' ? $letras : 'TA';
    }
}

if (!function_exists('foto_url')) {
    function foto_url(?string $ruta): ?string
    {
        $ruta = trim((string) $ruta);
        if ($ruta === '') return null;
        if (str_starts_with($ruta, 'uploads/')) {
            return '/' . ltrim($ruta, '/');
        }
        return '/assets/' . ltrim($ruta, '/');
    }
}

if (!function_exists('minutos_legibles')) {
    function minutos_legibles(?int $min): string
    {
        if ($min === null || $min <= 0) return 'sin dato';
        if ($min < 60) return '~' . $min . ' min';
        $h = intdiv($min, 60);
        $m = $min % 60;
        return '~' . $h . ' h' . ($m >= 30 ? ' ' . $m . ' min' : '');
    }
}

if (!function_exists('fecha_mes')) {
    function fecha_mes(?string $fecha): string
    {
        if (!$fecha) return '';
        $meses = ['ene','feb','mar','abr','may','jun','jul','ago','sep','oct','nov','dic'];
        $ts = strtotime($fecha);
        return $ts ? date('j', $ts) . ' ' . $meses[(int) date('n', $ts) - 1] . ' ' . date('Y', $ts) : '';
    }
}

if (!function_exists('nivel_verificacion')) {
    /** @return array{etiqueta:string,detalle:string} */
    function nivel_verificacion(int $nivel): array
    {
        return match ($nivel) {
            3 => ['etiqueta' => 'Verificación completa', 'detalle' => 'Identidad, domicilio y dos referencias de clientes revisadas a mano.'],
            2 => ['etiqueta' => 'Identidad y domicilio', 'detalle' => 'INE y comprobante de domicilio revisados. Falta referencias.'],
            1 => ['etiqueta' => 'Identidad revisada', 'detalle' => 'Nombre y teléfono verificados. Domicilio pendiente.'],
            default => ['etiqueta' => 'En verificación', 'detalle' => 'Todavía no completa el proceso. No mostramos sello.'],
        };
    }
}

if (!function_exists('categorias_oficio')) {
    /** @return array<string,array{0:string,1:string}> */
    function categorias_oficio(): array
    {
        return [
            'tecnico' => ['Técnicos, reparación y construcción', 'Obra, instalaciones, mantenimiento y reparaciones'],
            'servicios' => ['Servicios y comercio', 'Atención, alimentos, cuidado y reparto'],
            'campo' => ['Campo y rural', 'Producción, cultivo y labores del rancho'],
            'urbano' => ['Urbanos y de calle', 'Oficios del día a día en la ciudad'],
            'artesanal' => ['Artesanales y tradicionales', 'Técnicas heredadas y trabajo hecho a mano'],
        ];
    }
}

if (!function_exists('etiqueta_categoria')) {
    function etiqueta_categoria(?string $clave): string
    {
        $cats = categorias_oficio();
        return $cats[$clave][0] ?? 'Otros oficios';
    }
}

if (!function_exists('agrupar_oficios')) {
    /** @param array<int,array<string,mixed>> $oficios @return array<string,array<int,array<string,mixed>>> */
    function agrupar_oficios(array $oficios): array
    {
        $grupos = [];
        foreach ($oficios as $oficio) {
            $grupos[(string) ($oficio['categoria'] ?? 'tecnico')][] = $oficio;
        }
        return $grupos;
    }
}
