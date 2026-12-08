<?php

declare(strict_types=1);

namespace App\Domain\Exportacion;

/**
 * Genera SVG determinista para planos. Sin librerías: texto y trazos simples.
 */
final class Svg
{
    /**
     * Alzado frontal con puertas, entrepaños y cotas.
     * @param array<string,mixed> $spec
     * @param list<array<string,mixed>> $paneles
     */
    public static function alzado(array $spec, array $paneles): string
    {
        if (($spec['tipo'] ?? 'closet') === 'escritorio') {
            return self::alzadoEscritorio($spec, $paneles);
        }
        if (($spec['tipo'] ?? 'closet') === 'plantilla') {
            return self::alzadoPlantilla($spec);
        }
        if (($spec['tipo'] ?? 'closet') === 'plano') {
            return self::alzadoPlano($spec);
        }

        $ancho = (int) $spec['espacio']['ancho_mm'];
        $alto = (int) $spec['espacio']['alto_mm'];
        $zocalo = (int) $spec['parametros']['zocalo_mm'];
        $holgura = (int) $spec['parametros']['holgura_mm'];
        $modulos = (int) $spec['parametros']['modulos'];

        $W = $ancho - 2 * $holgura;
        $margenX = 90;
        $margenY = 60;
        $anchoUtil = 900 - 2 * $margenX;
        $altoUtil = 640 - 2 * $margenY - 30;
        $escala = min($anchoUtil / max(1, $W), $altoUtil / max(1, $alto));

        $w = $W * $escala;
        $h = $alto * $escala;
        $x = $margenX;
        $y = $margenY + ($altoUtil - $h) / 2;

        $puertas = null;
        foreach ($paneles as $p) {
            if ($p['rol'] === 'puerta') {
                $puertas = $p;
                break;
            }
        }

        $svg = [];
        $svg[] = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 900 640" width="900" height="640" role="img" aria-label="Alzado del clóset">';
        $svg[] = '<rect width="900" height="640" fill="#fffaf2"/>';
        $svg[] = '<g fill="none" stroke="#241a12" stroke-width="2">';
        $svg[] = sprintf('<rect x="%.1f" y="%.1f" width="%.1f" height="%.1f"/>', $x, $y, $w, $h);
        $svg[] = '</g>';

        $cuerpoAlto = $alto - $zocalo;
        $yPuertas = $y;
        $hPuertas = $cuerpoAlto * $escala;

        if ($puertas !== null) {
            $cantidad = (int) $puertas['cantidad'];
            $anchoPuerta = $w / max(1, $cantidad);
            $svg[] = '<g fill="#f4e7d6" stroke="#241a12" stroke-width="1.6">';
            for ($i = 0; $i < $cantidad; $i++) {
                $svg[] = sprintf(
                    '<rect x="%.1f" y="%.1f" width="%.1f" height="%.1f"/>',
                    $x + $i * $anchoPuerta + 1.5,
                    $yPuertas,
                    $anchoPuerta - 3,
                    $hPuertas
                );
            }
            $svg[] = '</g>';
            $svg[] = '<g fill="#241a12">';
            for ($i = 0; $i < $cantidad; $i++) {
                $cx = $x + $i * $anchoPuerta + ($i % 2 === 0 ? $anchoPuerta - 26 : 26);
                $svg[] = sprintf('<circle cx="%.1f" cy="%.1f" r="3.2"/>', $cx, $yPuertas + $hPuertas / 2);
            }
            $svg[] = '</g>';
        } else {
            $svg[] = '<g stroke="#241a12" stroke-width="1" opacity="0.55">';
            $divisiones = max(1, $modulos);
            for ($i = 1; $i < $divisiones; $i++) {
                $svg[] = sprintf('<line x1="%.1f" y1="%.1f" x2="%.1f" y2="%.1f"/>', $x + $i * $w / $divisiones, $y, $x + $i * $w / $divisiones, $y + $hPuertas);
            }
            $filas = max(1, (int) $spec['parametros']['entrepanos']);
            for ($j = 1; $j <= $filas; $j++) {
                $svg[] = sprintf('<line x1="%.1f" y1="%.1f" x2="%.1f" y2="%.1f"/>', $x, $y + $j * $hPuertas / ($filas + 1), $x + $w, $y + $j * $hPuertas / ($filas + 1));
            }
            $svg[] = '</g>';
        }

        if ($zocalo > 0) {
            $svg[] = sprintf(
                '<rect x="%.1f" y="%.1f" width="%.1f" height="%.1f" fill="#e8d5bd" stroke="#241a12" stroke-width="1"/>',
                $x + 8,
                $y + $cuerpoAlto * $escala,
                $w - 16,
                $zocalo * $escala
            );
        }

        // Cotas
        $svg[] = '<g stroke="#b45309" stroke-width="1" fill="#b45309" font-family="ui-monospace, monospace" font-size="13">';
        $yb = $y + $h + 34;
        $svg[] = sprintf('<line x1="%.1f" y1="%.1f" x2="%.1f" y2="%.1f"/>', $x, $yb, $x + $w, $yb);
        $svg[] = sprintf('<line x1="%.1f" y1="%.1f" x2="%.1f" y2="%.1f"/>', $x, $yb - 6, $x, $yb + 6);
        $svg[] = sprintf('<line x1="%.1f" y1="%.1f" x2="%.1f" y2="%.1f"/>', $x + $w, $yb - 6, $x + $w, $yb + 6);
        $svg[] = sprintf('<text x="%.1f" y="%.1f" text-anchor="middle" stroke="none">%d mm</text>', $x + $w / 2, $yb + 20, $W);

        $xl = $x - 36;
        $svg[] = sprintf('<line x1="%.1f" y1="%.1f" x2="%.1f" y2="%.1f"/>', $xl, $y, $xl, $y + $h);
        $svg[] = sprintf('<line x1="%.1f" y1="%.1f" x2="%.1f" y2="%.1f"/>', $xl - 6, $y, $xl + 6, $y);
        $svg[] = sprintf('<line x1="%.1f" y1="%.1f" x2="%.1f" y2="%.1f"/>', $xl - 6, $y + $h, $xl + 6, $y + $h);
        $svg[] = sprintf('<text x="%.1f" y="%.1f" text-anchor="middle" transform="rotate(-90 %.1f %.1f)" stroke="none">%d mm</text>', $xl - 10, $y + $h / 2, $xl - 10, $y + $h / 2, $alto);
        $svg[] = '</g>';

        $svg[] = '<text x="90" y="632" font-family="ui-monospace, monospace" font-size="10" fill="#6f5b4a" letter-spacing="1">ALZADO · ' . self::esc((string) ($spec['materiales']['cuerpo'] ?? '')) . ' · ' . ($puertas !== null ? (int) $puertas['cantidad'] . ' PUERTAS' : 'SIN PUERTAS') . ' · HUECO ' . $ancho . '</text>';
        $svg[] = '</svg>';

        return implode("\n", $svg);
    }


    /** @param array<string,mixed> $spec */
    private static function alzadoPlano(array $spec): string
    {
        $ancho = (int) $spec['espacio']['ancho_mm'];
        $alto = (int) $spec['espacio']['alto_mm'];
        $nombre = (string) ($spec['plan_nombre'] ?? 'Plano');
        $anchoUtil = 720; $altoUtil = 500;
        $escala = min($anchoUtil / max(1, $ancho), $altoUtil / max(1, $alto));
        $w = $ancho * $escala; $h = $alto * $escala;
        $x = 90 + ($anchoUtil - $w) / 2; $y = 60 + ($altoUtil - $h) / 2;
        $svg = [];
        $svg[] = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 900 640" width="900" height="640" role="img" aria-label="Alzado de plano">';
        $svg[] = '<rect width="900" height="640" fill="#fffaf2"/>';
        $svg[] = sprintf('<rect x="%.1f" y="%.1f" width="%.1f" height="%.1f" fill="#f4e7d6" stroke="#241a12" stroke-width="2"/>', $x, $y, $w, $h);
        $svg[] = '<g stroke="#b45309" stroke-width="1" fill="#b45309" font-family="ui-monospace, monospace" font-size="13">';
        $svg[] = sprintf('<line x1="%.1f" y1="%.1f" x2="%.1f" y2="%.1f"/>', $x, $y + $h + 32, $x + $w, $y + $h + 32);
        $svg[] = sprintf('<text x="%.1f" y="%.1f" text-anchor="middle" stroke="none">%d mm</text>', $x + $w / 2, $y + $h + 52, $ancho);
        $svg[] = sprintf('<text x="%.1f" y="%.1f" text-anchor="middle" transform="rotate(-90 %.1f %.1f)" stroke="none">%d mm</text>', $x - 48, $y + $h / 2, $x - 48, $y + $h / 2, $alto);
        $svg[] = '</g>';
        $svg[] = '<text x="90" y="632" font-family="ui-monospace, monospace" font-size="10" fill="#6f5b4a" letter-spacing="1">ALZADO ESQUEMÁTICO · ' . htmlspecialchars(mb_strtoupper($nombre), ENT_QUOTES, 'UTF-8') . '</text>';
        $svg[] = '</svg>';
        return implode("\n", $svg);
    }

    /**
     * Alzado esquemático de una plantilla (silla, mesa, cama, banco).
     * @param array<string,mixed> $spec
     */
    private static function alzadoPlantilla(array $spec): string
    {
        $ancho = (int) $spec['espacio']['ancho_mm'];
        $alto = (int) $spec['espacio']['alto_mm'];
        $definicion = \App\Domain\Plantillas\Catalogo::definicion((string) ($spec['plantilla_clave'] ?? ''));
        $nombre = (string) ($definicion['nombre'] ?? 'Plantilla');
        $anchoUtil = 720;
        $altoUtil = 500;
        $escala = min($anchoUtil / max(1, $ancho), $altoUtil / max(1, $alto));
        $w = $ancho * $escala;
        $h = $alto * $escala;
        $x = 90 + ($anchoUtil - $w) / 2;
        $y = 60 + ($altoUtil - $h) / 2;
        $linea = $y + $h * 0.55;

        $svg = [];
        $svg[] = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 900 640" width="900" height="640" role="img" aria-label="Alzado de ' . htmlspecialchars($nombre, ENT_QUOTES, 'UTF-8') . '">';
        $svg[] = '<rect width="900" height="640" fill="#fffaf2"/>';
        $svg[] = '<g fill="none" stroke="#241a12" stroke-width="2">';
        $svg[] = sprintf('<rect x="%.1f" y="%.1f" width="%.1f" height="%.1f"/>', $x, $y, $w, $h);
        $svg[] = sprintf('<line x1="%.1f" y1="%.1f" x2="%.1f" y2="%.1f" stroke-width="1.2"/>', $x, $linea, $x + $w, $linea);
        $svg[] = '</g>';
        $svg[] = '<g stroke="#b45309" stroke-width="1" fill="#b45309" font-family="ui-monospace, monospace" font-size="13">';
        $svg[] = sprintf('<line x1="%.1f" y1="%.1f" x2="%.1f" y2="%.1f"/>', $x, $y + $h + 32, $x + $w, $y + $h + 32);
        $svg[] = sprintf('<text x="%.1f" y="%.1f" text-anchor="middle" stroke="none">%d mm</text>', $x + $w / 2, $y + $h + 52, $ancho);
        $svg[] = sprintf('<line x1="%.1f" y1="%.1f" x2="%.1f" y2="%.1f"/>', $x - 36, $y, $x - 36, $y + $h);
        $svg[] = sprintf('<text x="%.1f" y="%.1f" text-anchor="middle" transform="rotate(-90 %.1f %.1f)" stroke="none">%d mm</text>', $x - 48, $y + $h / 2, $x - 48, $y + $h / 2, $alto);
        $svg[] = '</g>';
        $svg[] = '<text x="90" y="632" font-family="ui-monospace, monospace" font-size="10" fill="#6f5b4a" letter-spacing="1">ALZADO ESQUEMÁTICO · ' . htmlspecialchars(mb_strtoupper($nombre), ENT_QUOTES, 'UTF-8') . '</text>';
        $svg[] = '</svg>';
        return implode("\n", $svg);
    }

    /**
     * Alzado simple de escritorio: tapa, costados y cajón.
     * @param array<string,mixed> $spec
     * @param list<array<string,mixed>> $paneles
     */
    private static function alzadoEscritorio(array $spec, array $paneles): string
    {
        $ancho = (int) $spec['espacio']['ancho_mm'];
        $alto = (int) $spec['espacio']['alto_mm'];
        $cajones = (int) $spec['parametros']['cajones'];
        $e = 18;
        foreach ($paneles as $p) {
            if ($p['etiqueta'] === 'tablero') {
                $e = (int) $p['espesor_mm'];
                break;
            }
        }

        $anchoUtil = 720;
        $altoUtil = 500;
        $escala = min($anchoUtil / max(1, $ancho), $altoUtil / max(1, $alto));
        $w = $ancho * $escala;
        $h = $alto * $escala;
        $x = 90 + ($anchoUtil - $w) / 2;
        $y = 60 + ($altoUtil - $h) / 2;
        $espesor = max(3.0, $e * $escala);

        $svg = [];
        $svg[] = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 900 640" width="900" height="640" role="img" aria-label="Alzado del escritorio">';
        $svg[] = '<rect width="900" height="640" fill="#fffaf2"/>';
        $svg[] = '<g fill="#f4e7d6" stroke="#241a12" stroke-width="2">';
        $svg[] = sprintf('<rect x="%.1f" y="%.1f" width="%.1f" height="%.1f"/>', $x, $y, $w, $espesor);
        $svg[] = sprintf('<rect x="%.1f" y="%.1f" width="%.1f" height="%.1f"/>', $x, $y, $espesor, $h);
        $svg[] = sprintf('<rect x="%.1f" y="%.1f" width="%.1f" height="%.1f"/>', $x + $w - $espesor, $y, $espesor, $h);
        $svg[] = '</g>';

        if ($cajones > 0) {
            $anchoCajon = min(400, max(250, intdiv($ancho, 2) - $e));
            $cw = $anchoCajon * $escala;
            $ch = 160 * $escala;
            $cx = $x + $w - $cw - $espesor;
            $cy = $y + ($alto - $e - 170) * $escala;
            $svg[] = sprintf('<rect x="%.1f" y="%.1f" width="%.1f" height="%.1f" fill="#efd8c0" stroke="#241a12" stroke-width="1.6"/>', $cx, $cy, $cw, $ch);
            $svg[] = sprintf('<line x1="%.1f" y1="%.1f" x2="%.1f" y2="%.1f" stroke="#241a12" stroke-width="1.2"/>', $cx + $cw / 2, $cy + 10, $cx + $cw / 2, $cy + $ch - 10);
        }

        $svg[] = '<g stroke="#b45309" stroke-width="1" fill="#b45309" font-family="ui-monospace, monospace" font-size="13">';
        $yb = $y + $h + 34;
        $svg[] = sprintf('<line x1="%.1f" y1="%.1f" x2="%.1f" y2="%.1f"/>', $x, $yb, $x + $w, $yb);
        $svg[] = sprintf('<line x1="%.1f" y1="%.1f" x2="%.1f" y2="%.1f"/>', $x, $yb - 6, $x, $yb + 6);
        $svg[] = sprintf('<line x1="%.1f" y1="%.1f" x2="%.1f" y2="%.1f"/>', $x + $w, $yb - 6, $x + $w, $yb + 6);
        $svg[] = sprintf('<text x="%.1f" y="%.1f" text-anchor="middle" stroke="none">%d mm</text>', $x + $w / 2, $yb + 20, $ancho);

        $xl = $x - 36;
        $svg[] = sprintf('<line x1="%.1f" y1="%.1f" x2="%.1f" y2="%.1f"/>', $xl, $y, $xl, $y + $h);
        $svg[] = sprintf('<line x1="%.1f" y1="%.1f" x2="%.1f" y2="%.1f"/>', $xl - 6, $y, $xl + 6, $y);
        $svg[] = sprintf('<line x1="%.1f" y1="%.1f" x2="%.1f" y2="%.1f"/>', $xl - 6, $y + $h, $xl + 6, $y + $h);
        $svg[] = sprintf('<text x="%.1f" y="%.1f" text-anchor="middle" transform="rotate(-90 %.1f %.1f)" stroke="none">%d mm</text>', $xl - 10, $y + $h / 2, $xl - 10, $y + $h / 2, $alto);
        $svg[] = '</g>';

        $svg[] = '<text x="90" y="632" font-family="ui-monospace, monospace" font-size="10" fill="#6f5b4a" letter-spacing="1">ALZADO · ESCRITORIO · ' . $cajones . ' CAJÓN(ES)</text>';
        $svg[] = '</svg>';

        return implode("\n", $svg);
    }

    /**
     * Mapa de corte de un tablero.
     * @param array<string,mixed> $tablero
     */
    /**
     * Ficha técnica de una pieza con su diagrama y medidas.
     * @param array<string,mixed> $pieza
     */
    public static function pieza(array $pieza): string
    {
        $largo = max(1, (int) ($pieza['largo_mm'] ?? 1));
        $ancho = max(1, (int) ($pieza['ancho_mm'] ?? 1));
        $espesor = max(1, (int) ($pieza['espesor_mm'] ?? 1));
        $numero = isset($pieza['numero']) ? (int) $pieza['numero'] : 0;
        $nombre = (string) ($pieza['etiqueta'] ?? 'Pieza');
        $margen = 62;
        $escala = min((500 - 2 * $margen) / $largo, (250 - 2 * $margen) / $ancho);
        $w = $largo * $escala;
        $h = $ancho * $escala;
        $x = 250 - $w / 2;
        $y = 120 - $h / 2;
        $svg = [];
        $svg[] = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 500 250" width="500" height="250" role="img" aria-label="Pieza">';
        $svg[] = '<rect width="500" height="250" fill="#fffaf2"/>';
        $svg[] = sprintf('<rect x="%.1f" y="%.1f" width="%.1f" height="%.1f" fill="#f3e2cc" stroke="#241a12" stroke-width="2"/>', $x, $y, $w, $h);
        $svg[] = '<g stroke="#b45309" stroke-width="1" fill="#b45309" font-family="ui-monospace, monospace" font-size="12">';
        $svg[] = sprintf('<line x1="%.1f" y1="%.1f" x2="%.1f" y2="%.1f"/>', $x, $y + $h + 22, $x + $w, $y + $h + 22);
        $svg[] = sprintf('<text x="%.1f" y="%.1f" text-anchor="middle" stroke="none">%d mm</text>', $x + $w / 2, $y + $h + 38, $largo);
        $svg[] = sprintf('<line x1="%.1f" y1="%.1f" x2="%.1f" y2="%.1f"/>', $x - 26, $y, $x - 26, $y + $h);
        $svg[] = sprintf('<text x="%.1f" y="%.1f" text-anchor="middle" transform="rotate(-90 %.1f %.1f)" stroke="none">%d mm</text>', $x - 38, $y + $h / 2, $x - 38, $y + $h / 2, $ancho);
        $svg[] = '</g>';
        $svg[] = '<text x="20" y="26" font-family="ui-monospace, monospace" font-size="13" fill="#241a12">#' . $numero . ' · ' . self::esc(mb_strimwidth($nombre, 0, 38, '…')) . '</text>';
        $svg[] = '<text x="20" y="44" font-family="ui-monospace, monospace" font-size="10" fill="#6f5b4a">' . $largo . ' × ' . $ancho . ' × ' . $espesor . ' mm · canto ' . number_format(((int) ($pieza['cantos_mm'] ?? 0) * (int) ($pieza['cantidad'] ?? 1)) / 1000, 2) . ' m</text>';
        $svg[] = '</svg>';
        return implode("\n", $svg);
    }

    public static function corte(array $tablero): string
    {
        $largo = (int) $tablero['largo_mm'];
        $ancho = (int) $tablero['ancho_mm'];
        $margen = 40;
        $escala = min((900 - 2 * $margen) / max(1, $largo), (640 - 2 * $margen - 40) / max(1, $ancho));
        $w = $largo * $escala;
        $h = $ancho * $escala;
        $x0 = (900 - $w) / 2;
        $y0 = 60 + (540 - $h) / 2;

        $svg = [];
        $svg[] = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 900 640" width="900" height="640" role="img" aria-label="Mapa de corte">';
        $svg[] = '<rect width="900" height="640" fill="#fffaf2"/>';
        $svg[] = sprintf('<rect x="%.1f" y="%.1f" width="%.1f" height="%.1f" fill="#f7f1e6" stroke="#241a12" stroke-width="2"/>', $x0, $y0, $w, $h);

        foreach ($tablero['piezas'] as $indice => $pieza) {
            $px = $x0 + $pieza['x_mm'] * $escala;
            $py = $y0 + $pieza['y_mm'] * $escala;
            $pw = $pieza['largo_mm'] * $escala;
            $ph = $pieza['ancho_mm'] * $escala;
            $fill = $indice % 2 === 0 ? '#f3e2cc' : '#ead3b4';
            $svg[] = sprintf(
                '<rect x="%.1f" y="%.1f" width="%.1f" height="%.1f" fill="%s" stroke="#241a12" stroke-width="1"/>',
                $px,
                $py,
                max(0.5, $pw),
                max(0.5, $ph),
                $fill
            );
            if ($pw > 64 && $ph > 30) {
                $prefijo = isset($pieza['numero']) ? '#' . (int) $pieza['numero'] . ' ' : '';
                $label = self::esc(mb_strimwidth($prefijo . (string) $pieza['etiqueta'], 0, 22, '…'));
                $svg[] = sprintf(
                    '<text x="%.1f" y="%.1f" font-family="ui-monospace, monospace" font-size="9" fill="#241a12" text-anchor="middle">%s</text>',
                    $px + $pw / 2,
                    $py + $ph / 2 - 2,
                    $label
                );
                $svg[] = sprintf(
                    '<text x="%.1f" y="%.1f" font-family="ui-monospace, monospace" font-size="8" fill="#6f5b4a" text-anchor="middle">%d×%d</text>',
                    $px + $pw / 2,
                    $py + $ph / 2 + 10,
                    $pieza['largo_mm'],
                    $pieza['ancho_mm']
                );
            }
        }

        $svg[] = sprintf(
            '<text x="40" y="34" font-family="ui-monospace, monospace" font-size="12" fill="#241a12">TABLERO %d · %s · %d×%d mm</text>',
            $tablero['indice'],
            self::esc((string) $tablero['material_sku']),
            $largo,
            $ancho
        );
        $svg[] = sprintf(
            '<text x="860" y="34" text-anchor="end" font-family="ui-monospace, monospace" font-size="12" fill="#b45309">merma %.1f %%</text>',
            (float) ($tablero['desperdicio_pct'] ?? 0)
        );
        $svg[] = '</svg>';

        return implode("\n", $svg);
    }

    private static function esc(string $texto): string
    {
        return htmlspecialchars($texto, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
