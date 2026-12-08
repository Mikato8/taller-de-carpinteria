<?php

declare(strict_types=1);

namespace App\Support;

use App\Domain\Catalogo;
use App\Domain\Exportacion\Svg;
use Dompdf\Dompdf;
use Dompdf\Options;
use RuntimeException;

/**
 * Paquete PDF para el taller: resumen, alzado, despiece, mapas de corte,
 * orden de corte, ensamble y costos. Dompdf (LGPL-2.1) solo envuelve el HTML;
 * los planos son SVG propios embebidos como data URI.
 */
final class Pdf
{
    /**
     * @param array<string,mixed> $datos paquete de CalculoController
     */
    public static function generar(array $datos, string $nombre, ?string $imagen3d = null): string
    {
        $autoload = BASE_PATH . '/vendor/autoload.php';
        if (is_file($autoload)) {
            require_once $autoload;
        }
        if (!class_exists(Dompdf::class)) {
            throw new RuntimeException('El generador de PDF no está instalado en el servidor.');
        }

        $html = self::html($datos, $nombre, $imagen3d);

        $options = new Options();
        $options->set('isRemoteEnabled', true);
        $options->set('chroot', $imagen3d !== null && is_file($imagen3d) ? dirname($imagen3d) : sys_get_temp_dir());
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('dpi', 110);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return (string) $dompdf->output();
    }

    /** @param array<string,mixed> $d */
    private static function html(array $d, string $nombre, ?string $imagen3d = null): string
    {
        $spec = $d['spec'];
        $c = $d['costos'];
        $r = $d['corte']['resumen'];
        $m = $d['metricas'];
        $material = Catalogo::material((string) $spec['materiales']['cuerpo']);
        $materialNombre = (string) ($material['nombre'] ?? $spec['materiales']['cuerpo']);
        $tipo = match ($spec['tipo']) {
            'librero' => 'Librero',
            'escritorio' => 'Escritorio',
            'plantilla' => (string) (\App\Domain\Plantillas\Catalogo::definicion((string) ($spec['plantilla_clave'] ?? ''))['nombre'] ?? 'Mueble'),
            'plano' => (string) ($spec['plan_nombre'] ?? 'Plano'),
            default => 'Clóset',
        };

        $estilo = <<<CSS
@page { margin: 14mm 12mm 18mm; }
body { font-family: "DejaVu Sans", sans-serif; font-size: 9.2pt; color: #241a12; }
h1 { font-size: 22pt; margin: 2mm 0 1mm; }
h2 { font-size: 12.5pt; margin: 6mm 0 2mm; padding-bottom: 1mm; border-bottom: 0.6pt solid #241a12; }
.sub { color: #6f5b4a; font-size: 9pt; margin: 0 0 3mm; }
.cab { width: 100%; border-bottom: 1pt solid #241a12; padding-bottom: 2mm; margin-bottom: 2mm; }
.cab td { vertical-align: bottom; }
.marca { font-size: 15pt; font-weight: bold; }
.fecha { text-align: right; color: #6f5b4a; font-size: 8pt; }
table { width: 100%; border-collapse: collapse; }
th, td { padding: 1.6mm 1.8mm; border-bottom: 0.4pt solid #ddd2c2; text-align: left; vertical-align: top; }
th { font-size: 7.2pt; text-transform: uppercase; letter-spacing: 0.4pt; color: #6f5b4a; border-bottom: 0.7pt solid #241a12; }
.num { text-align: right; font-family: "DejaVu Sans Mono", monospace; }
.kpis td { width: 25%; border: 0.5pt solid #ddd2c2; padding: 2.4mm; }
.kpis .rotulo { display: block; font-size: 7pt; color: #6f5b4a; text-transform: uppercase; }
.kpis .valor { display: block; font-size: 14pt; font-weight: bold; margin-top: 1mm; }
.plano { text-align: center; margin: 2mm 0; }
.plano img { width: 100%; max-width: 172mm; }
.page-break { page-break-before: always; }
.mini { font-size: 8pt; margin-top: 2mm; }
.pasos { margin: 0; padding-left: 5mm; }
.pasos li { margin-bottom: 2.6mm; }
.pasos .meta { color: #6f5b4a; font-size: 8pt; }
.aviso { border-left: 2.5pt solid #b45309; background: #fdf1e3; padding: 2mm 3mm; margin-bottom: 2mm; font-size: 8.6pt; }
.aviso b { display: block; margin-bottom: 0.6mm; }
.disclaimer { margin-top: 5mm; padding-top: 2mm; border-top: 0.5pt solid #ddd2c2; color: #6f5b4a; font-size: 7.2pt; line-height: 1.35; }
.pie-doc { position: fixed; bottom: -12mm; left: 0; right: 0; color: #8a7561; font-size: 7pt; text-align: center; }
.ficha { width: 100%; border: 0.5pt solid #ddd2c2; margin-bottom: 4mm; page-break-inside: avoid; }
.ficha td { vertical-align: top; padding: 2mm; }
.ficha .ficha-img { width: 58%; text-align: center; }
.ficha .ficha-img img { width: 100%; max-width: 96mm; }
.ficha .ficha-datos { width: 42%; font-size: 8.2pt; line-height: 1.45; }
.ficha .ficha-datos b { font-size: 10pt; }
CSS;

        $html = '<html><head><meta charset="utf-8"><style>' . $estilo . '</style></head><body>';
        $html .= '<div class="pie-doc">TallerAbierto · documento informativo · no certifica cumplimiento de normas</div>';
        $html .= '<table class="cab"><tr><td class="marca">TallerAbierto</td>'
            . '<td class="fecha">' . self::e(date('d/m/Y H:i')) . ' · ' . self::e((string) config('version')) . '</td></tr></table>';
        $html .= '<h1>' . self::e($nombre) . '</h1>';
        $html .= '<p class="sub">' . self::e($tipo) . ' · ' . (int) $spec['espacio']['ancho_mm'] . ' × '
            . (int) $spec['espacio']['alto_mm'] . ' × ' . (int) $spec['espacio']['fondo_mm'] . ' mm · '
            . self::e($materialNombre) . '</p>';

        $html .= '<table class="kpis"><tr>'
            . '<td><span class="rotulo">Piezas</span><span class="valor">' . (int) $m['piezas'] . '</span></td>'
            . '<td><span class="rotulo">Tableros</span><span class="valor">' . (int) $r['tableros'] . '</span></td>'
            . '<td><span class="rotulo">Merma</span><span class="valor">' . (float) $r['desperdicio_pct'] . ' %</span></td>'
            . '<td><span class="rotulo">Precio con IVA</span><span class="valor">$' . number_format((float) $c['precio_redondeado_con_iva_mxn'], 0) . '</span></td>'
            . '</tr></table>';

        if ($d['avisos'] !== []) {
            $html .= '<h2>Revisar antes de cortar</h2>';
            foreach ($d['avisos'] as $a) {
                $html .= '<div class="aviso"><b>' . self::e((string) $a['titulo']) . '</b>'
                    . self::e((string) $a['mensaje']) . '<br><i>' . self::e((string) $a['referencia']) . '</i></div>';
            }
        }

        $html .= '<h2>Alzado</h2><div class="plano">' . self::img((string) $d['planos']['alzado']) . '</div>';
        if ($imagen3d !== null && is_file($imagen3d)) {
            $html .= '<h2>Vista 3D de piezas</h2><div class="plano"><img src="' . self::e($imagen3d) . '" alt="Vista 3D de piezas" style="width:100%;"></div>';
        }

        $html .= '<div class="page-break"></div><h2>Despiece</h2>';
        $html .= '<table><thead><tr><th>#</th><th>Pieza</th><th>Rol</th><th>Material</th><th>L × A × E (mm)</th><th>Cant.</th><th>Veta</th><th>Canto (m)</th></tr></thead><tbody>';
        foreach ($d['paneles'] as $indice => $p) {
            $numero = isset($p['numero']) ? (int) $p['numero'] : $indice + 1;
            $html .= '<tr><td class="num">' . $numero . '</td><td><b>' . self::e((string) $p['etiqueta']) . '</b></td>'
                . '<td>' . self::e((string) $p['rol']) . '</td>'
                . '<td>' . self::e((string) $p['material_sku']) . '</td>'
                . '<td class="num">' . (int) $p['largo_mm'] . ' × ' . (int) $p['ancho_mm'] . ' × ' . (int) $p['espesor_mm'] . '</td>'
                . '<td class="num">' . (int) $p['cantidad'] . '</td>'
                . '<td>' . self::e((string) $p['veta']) . '</td>'
                . '<td class="num">' . number_format(((int) $p['cantos_mm'] * (int) $p['cantidad']) / 1000, 2) . '</td></tr>';
        }
        $html .= '</tbody></table>';

        $html .= '<div class="page-break"></div><h2>Fichas de pieza</h2>';
        foreach ($d['paneles'] as $indice => $p) {
            $numero = isset($p['numero']) ? (int) $p['numero'] : $indice + 1;
            $html .= '<table class="ficha"><tr><td class="ficha-img">' . self::img(Svg::pieza($p)) . '</td><td class="ficha-datos">'
                . '<b>#' . $numero . ' · ' . self::e((string) $p['etiqueta']) . '</b><br>'
                . 'Largo × ancho × espesor: ' . (int) $p['largo_mm'] . ' × ' . (int) $p['ancho_mm'] . ' × ' . (int) $p['espesor_mm'] . ' mm<br>'
                . 'Cantidad: ' . (int) $p['cantidad'] . ' · Material: ' . self::e((string) $p['material_sku']) . '<br>'
                . 'Veta: ' . self::e((string) $p['veta']) . ' · Canto: ' . number_format(((int) $p['cantos_mm'] * (int) $p['cantidad']) / 1000, 2) . ' m'
                . (!empty($p['notas']) ? '<br><i>' . self::e((string) $p['notas']) . '</i>' : '')
                . '</td></tr></table>';
        }

        $html .= '<h2>Resumen de corte</h2><table><tbody>'
            . '<tr><td>Tableros</td><td class="num">' . (int) $r['tableros'] . '</td></tr>'
            . '<tr><td>Área de piezas</td><td class="num">' . (float) $r['area_piezas_m2'] . ' m²</td></tr>'
            . '<tr><td>Área comprada</td><td class="num">' . (float) $r['area_tableros_m2'] . ' m²</td></tr>'
            . '<tr><td>Merma</td><td class="num">' . (float) $r['desperdicio_pct'] . ' %</td></tr>'
            . '<tr><td>Cortes</td><td class="num">' . (int) $r['cortes'] . '</td></tr>'
            . '<tr><td>Sobrantes reutilizables</td><td class="num">' . (float) $r['sobrantes_m2'] . ' m²</td></tr>'
            . '<tr><td>Kerf / orilla</td><td class="num">' . (float) $r['kerf_mm'] . ' / ' . (int) $r['orilla_mm'] . ' mm</td></tr>'
            . '</tbody></table>';

        $html .= '<h2>Secuencia de ensamble</h2><ol class="pasos">';
        foreach ($d['ensamble']['pasos'] as $paso) {
            $html .= '<li><b>' . self::e((string) $paso['titulo']) . '</b> · ' . (int) $paso['minutos'] . ' min<br>'
                . self::e((string) $paso['descripcion']) . '<br><span class="meta">Herramienta: '
                . self::e((string) $paso['herramienta']) . ' · Fijación: ' . self::e((string) $paso['fijacion']) . '</span></li>';
        }
        $html .= '</ol>';

        $html .= '<h2>Costos (MXN)</h2><table><thead><tr><th>Partida</th><th class="num">Importe</th></tr></thead><tbody>';
        foreach ($c['partidas'] as $partida) {
            $html .= '<tr><td>' . self::e((string) $partida['concepto']) . '</td><td class="num">$' . number_format((float) $partida['mxn'], 2) . '</td></tr>';
        }
        $html .= '</tbody><tfoot>'
            . '<tr><td><b>Costo directo</b></td><td class="num"><b>$' . number_format((float) $c['costo_directo_mxn'], 2) . '</b></td></tr>'
            . '<tr><td>Precio sin IVA (' . (float) $c['margen_pct'] . ' % margen)</td><td class="num">$' . number_format((float) $c['precio_sin_iva_mxn'], 2) . '</td></tr>'
            . '<tr><td>IVA (' . (float) $c['iva_pct'] . ' %)</td><td class="num">$' . number_format((float) $c['precio_con_iva_mxn'] - (float) $c['precio_sin_iva_mxn'], 2) . '</td></tr>'
            . '<tr><td><b>Precio con IVA</b></td><td class="num"><b>$' . number_format((float) $c['precio_con_iva_mxn'], 2) . '</b></td></tr>'
            . '<tr><td>Sugerido para vender</td><td class="num">$' . number_format((float) $c['precio_redondeado_con_iva_mxn'], 0) . '</td></tr>'
            . '</tfoot></table>';

        foreach ($d['corte']['tableros'] as $i => $tablero) {
            $html .= '<div class="page-break"></div><h2>Tablero ' . (int) $tablero['indice'] . ' · '
                . self::e((string) $tablero['material_sku']) . '</h2>';
            $html .= '<div class="plano">' . self::img((string) $d['planos']['corte'][$i]) . '</div>';
            $html .= '<table class="mini"><thead><tr><th>#</th><th>Pasada</th><th>Guía (mm)</th><th>Largo (mm)</th></tr></thead><tbody>';
            foreach ($tablero['cortes'] as $corte) {
                $html .= '<tr><td class="num">' . (int) $corte['orden'] . '</td><td>' . self::e((string) $corte['tipo']) . '</td>'
                    . '<td class="num">' . (int) $corte['guia_mm'] . '</td><td class="num">' . (int) $corte['largo_mm'] . '</td></tr>';
            }
            $html .= '</tbody></table>';
        }

        $html .= '<div class="disclaimer">TallerAbierto ofrece orientación técnica y educativa. No certifica el cumplimiento '
            . 'de normas oficiales mexicanas. Las normas citadas pueden haber sido modificadas o canceladas; consulta la '
            . 'versión vigente en el DOF. Los precios son de referencia y deben confirmarse con el proveedor. '
            . 'La verificación de cumplimiento corresponde a la autoridad o al organismo certificador.</div>';

        return $html . '</body></html>';
    }

    private static function img(string $svg): string
    {
        return '<img src="data:image/svg+xml;base64,' . base64_encode($svg) . '" alt="">';
    }

    private static function e(string $texto): string
    {
        return htmlspecialchars($texto, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
