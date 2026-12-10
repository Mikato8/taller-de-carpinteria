<?php

declare(strict_types=1);

namespace App\Domain\Biblioteca;

/**
 * Puente de solo lectura con la skill libros-pdf.
 * Lee notas y capítulos ingeridos; no descarga ni redistribuye libros.
 */
final class SkillLibros
{
    public static function disponible(): bool
    {
        return self::home() !== '';
    }

    /**
     * Busca fragmentos en notas y capítulos ingeridos.
     * @return list<array{fuente:string,documento:string,capitulo:string,pagina:int|null,texto:string}>
     */
    public static function buscar(string $consulta, int $limite = 4): array
    {
        $home = self::home();
        if ($home === '') {
            return [];
        }
        $terminos = self::terminos($consulta);
        if ($terminos === []) {
            return [];
        }
        $archivos = [];
        foreach (glob($home . '/notas/*/*.md') ?: [] as $ruta) {
            $archivos[] = ['ruta' => $ruta, 'tipo' => 'nota'];
        }
        foreach (glob($home . '/.ingesta/*/cap-*.txt') ?: [] as $ruta) {
            $archivos[] = ['ruta' => $ruta, 'tipo' => 'capitulo'];
        }
        $hallazgos = [];
        foreach ($archivos as $archivo) {
            $ruta = $archivo['ruta'];
            if (!is_file($ruta) || filesize($ruta) > 900_000) {
                continue;
            }
            $texto = (string) file_get_contents($ruta);
            $score = 0;
            $posiciones = [];
            foreach ($terminos as $termino) {
                $cantidad = substr_count(mb_strtolower($texto), $termino);
                if ($cantidad > 0) {
                    $score += $cantidad * ($archivo['tipo'] === 'nota' ? 2 : 1);
                    $pos = mb_stripos(mb_strtolower($texto), $termino);
                    if ($pos !== false) {
                        $posiciones[] = $pos;
                    }
                }
            }
            if ($score <= 0) {
                continue;
            }
            $inicio = max(0, min($posiciones) - 260);
            $fragmento = mb_substr($texto, $inicio, 620);
            $fragmento = trim((string) preg_replace('/\s+/u', ' ', $fragmento));
            $slug = basename(dirname($ruta));
            $meta = self::meta($home, $slug);
            $documento = (string) ($meta['titulo'] ?? self::tituloDesdeSlug($slug));
            if ($archivo['tipo'] === 'nota' && preg_match('/^#\s+(.+)$/m', $texto, $tituloNota) === 1) {
                $documento = trim($tituloNota[1]);
            }
            $capitulo = $archivo['tipo'] === 'nota' ? 'Notas de estudio' : basename($ruta, '.txt');
            $pagina = null;
            if (preg_match('/(\d+)\s*[-–]\s*(\d+)/', $capitulo, $m) === 1) {
                $pagina = (int) $m[1];
            }
            $hallazgos[] = [
                'fuente' => 'Skill-libros',
                'documento' => $documento,
                'capitulo' => $capitulo,
                'pagina' => $pagina,
                'texto' => mb_substr($fragmento, 0, 420),
                '_score' => $score,
            ];
        }
        usort($hallazgos, static fn (array $a, array $b): int => $b['_score'] <=> $a['_score']);
        return array_map(static function (array $h): array {
            unset($h['_score']);
            return $h;
        }, array_slice($hallazgos, 0, max(1, min(8, $limite))));
    }

    /** @return array<string,mixed> Resumen para diagnóstico/admin. */
    public static function estado(): array
    {
        $home = self::home();
        if ($home === '') {
            return ['disponible' => false, 'notas' => 0, 'capitulos' => 0, 'home' => null];
        }
        return [
            'disponible' => true,
            'notas' => count(glob($home . '/notas/*/*.md') ?: []),
            'capitulos' => count(glob($home . '/.ingesta/*/cap-*.txt') ?: []),
            'home' => $home,
        ];
    }

    private static function home(): string
    {
        $candidatos = array_filter([
            getenv('LIBROS_PDF_HOME') ?: null,
            dirname(BASE_PATH) . '/biblioteca-pdf',
            BASE_PATH . '/storage/skill-libros',
        ]);
        foreach ($candidatos as $ruta) {
            if (is_dir($ruta)) {
                return rtrim($ruta, '/');
            }
        }
        return '';
    }

    /** @return list<string> */
    private static function terminos(string $consulta): array
    {
        $texto = mb_strtolower($consulta);
        $partes = preg_split('/[^\p{L}\p{N}]+/u', $texto) ?: [];
        $vacias = ['para', 'como', 'quiero', 'hacer', 'desde', 'este', 'esta', 'unos', 'unas', 'con', 'por', 'los', 'las', 'del', 'una', 'que'];
        $sinonimos = [
            'coche' => ['car', 'vehicle', 'automobile'], 'carro' => ['car', 'vehicle'],
            'juguete' => ['toy', 'toys', 'play'], 'niño' => ['child', 'children', 'kid'],
            'niños' => ['child', 'children', 'kids'], 'madera' => ['wood', 'lumber', 'timber'],
            'mesa' => ['table'], 'silla' => ['chair'], 'cama' => ['bed'],
            'ropero' => ['closet', 'cabinet', 'wardrobe'], 'cocina' => ['kitchen'],
            'medida' => ['measurement', 'dimension'], 'medidas' => ['measurements', 'dimensions'],
            'union' => ['joint', 'joinery'], 'unión' => ['joint', 'joinery'],
            'cajon' => ['drawer'], 'cajón' => ['drawer'], 'estante' => ['shelf'],
            'plan' => ['plan', 'plans'], 'planos' => ['plans', 'drawings'],
        ];
        $terminos = [];
        foreach ($partes as $parte) {
            if (mb_strlen($parte) >= 4 && !in_array($parte, $vacias, true)) {
                $terminos[$parte] = true;
                foreach ($sinonimos[$parte] ?? [] as $equivalente) {
                    $terminos[$equivalente] = true;
                }
            }
            if (count($terminos) >= 12) break;
        }
        return array_keys($terminos);
    }

    /** @return array<string,mixed> */
    private static function meta(string $home, string $slug): array
    {
        $ruta = $home . '/.ingesta/' . $slug . '/meta.json';
        if (!is_file($ruta)) return [];
        $datos = json_decode((string) file_get_contents($ruta), true);
        if (!is_array($datos)) return [];
        $titulo = basename((string) ($datos['archivo'] ?? $slug), '.pdf');
        return ['titulo' => $titulo, 'tema' => $datos['tema'] ?? null, 'paginas' => $datos['paginas'] ?? null];
    }

    private static function tituloDesdeSlug(string $slug): string
    {
        return ucwords(str_replace('-', ' ', $slug));
    }
}
