<?php

declare(strict_types=1);

namespace App\Domain\Biblioteca;

use RuntimeException;
use ZipArchive;

final class Extractor
{
    /**
     * Extrae texto por página. Para PDF usa smalot/pdfparser (texto digital);
     * si el PDF es escaneado no hay texto y se devuelve un error explicable.
     *
     * @return array{paginas:int,textos:list<array{pagina:int,texto:string}>}
     */
    public static function extraer(string $ruta, string $extension): array
    {
        $extension = strtolower($extension);
        return match ($extension) {
            'pdf' => self::pdf($ruta),
            'txt', 'md' => self::textoPlano($ruta),
            'docx' => self::docx($ruta),
            default => throw new RuntimeException('Formato no soportado. Usa PDF, TXT, MD o DOCX.'),
        };
    }

    /** @return array{paginas:int,textos:list<array{pagina:int,texto:string}>} */
    private static function pdf(string $ruta): array
    {
        $autoload = BASE_PATH . '/vendor/autoload.php';
        if (!is_file($autoload)) {
            throw new RuntimeException('Falta el extractor de PDF en el servidor.');
        }
        require_once $autoload;
        if (!class_exists(\Smalot\PdfParser\Parser::class)) {
            throw new RuntimeException('Falta el extractor de PDF en el servidor.');
        }

        try {
            $pdf = (new \Smalot\PdfParser\Parser())->parseFile($ruta);
        } catch (\Throwable $e) {
            throw new RuntimeException('No se pudo leer el PDF. Verifica que no esté dañado.');
        }

        $paginas = $pdf->getPages();
        if (count($paginas) > 500) {
            throw new RuntimeException('El PDF tiene demasiadas páginas (máximo 500).');
        }

        $textos = [];
        foreach ($paginas as $indice => $pagina) {
            $texto = self::limpiar($pagina->getText());
            if ($texto !== '') {
                $textos[] = ['pagina' => $indice + 1, 'texto' => $texto];
            }
        }
        if ($textos === []) {
            throw new RuntimeException('El PDF no tiene texto seleccionable. Por ahora no se puede leer un PDF escaneado; necesitaría OCR.');
        }

        return ['paginas' => count($paginas), 'textos' => $textos];
    }

    /** @return array{paginas:int,textos:list<array{pagina:int,texto:string}>} */
    private static function textoPlano(string $ruta): array
    {
        $texto = self::limpiar((string) file_get_contents($ruta));
        if ($texto === '') {
            throw new RuntimeException('El archivo está vacío.');
        }
        return ['paginas' => 1, 'textos' => [['pagina' => 1, 'texto' => $texto]]];
    }

    /** @return array{paginas:int,textos:list<array{pagina:int,texto:string}>} */
    private static function docx(string $ruta): array
    {
        if (!class_exists(ZipArchive::class)) {
            throw new RuntimeException('Falta la extensión ZIP para leer DOCX.');
        }
        $zip = new ZipArchive();
        if ($zip->open($ruta) !== true) {
            throw new RuntimeException('No se pudo abrir el DOCX.');
        }
        $xml = $zip->getFromName('word/document.xml');
        $zip->close();
        if (!is_string($xml) || $xml === '') {
            throw new RuntimeException('El DOCX no contiene texto legible.');
        }

        $xml = str_replace(
            ['</w:p>', '<w:br/>', '<w:tab/>'],
            ["\n", "\n", "\t"],
            $xml
        );
        $texto = self::limpiar(html_entity_decode(strip_tags($xml), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if ($texto === '') {
            throw new RuntimeException('El DOCX no contiene texto legible.');
        }

        return ['paginas' => 1, 'textos' => [['pagina' => 1, 'texto' => $texto]]];
    }

    public static function limpiar(string $texto): string
    {
        $texto = str_replace(["\r\n", "\r", "\0"], ["\n", "\n", ''], $texto);
        $texto = (string) preg_replace('/[ \t]+/u', ' ', $texto);
        $texto = (string) preg_replace('/\n{3,}/u', "\n\n", $texto);
        return trim($texto);
    }
}
