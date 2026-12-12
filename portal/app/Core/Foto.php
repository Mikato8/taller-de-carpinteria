<?php
declare(strict_types=1);

namespace TallerAbierto\Core;

final class Foto
{
    private const MAX_BYTES = 8 * 1024 * 1024;
    private const MAX_PIXELES = 24000000;

    /** Devuelve un mensaje de error o null si el archivo es válido/ausente. */
    public static function validar(array $archivo, int $minimo = 120): ?string
    {
        $error = $archivo['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($error === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if ($error !== UPLOAD_ERR_OK) {
            return 'No pudimos subir la imagen. Intenta de nuevo.';
        }
        if (($archivo['size'] ?? 0) > self::MAX_BYTES) {
            return 'La imagen pesa más de 8 MB. Toma una foto más ligera o comprímela.';
        }
        if (($archivo['size'] ?? 0) < 1024) {
            return 'La imagen está vacía o dañada.';
        }
        $info = @getimagesize((string) $archivo['tmp_name']);
        if ($info === false || empty($info['mime'])) {
            return 'El archivo no es una imagen válida (JPG, PNG o WebP).';
        }
        if (!in_array($info['mime'], ['image/jpeg', 'image/png', 'image/webp'], true)) {
            return 'Formato no permitido. Usa JPG, PNG o WebP.';
        }
        if (($info[0] * $info[1]) > self::MAX_PIXELES) {
            return 'La imagen es demasiado grande. Redúcela e intenta de nuevo.';
        }
        if ($info[0] < $minimo || $info[1] < $minimo) {
            return 'La imagen es muy pequeña. Usa una de al menos ' . $minimo . '×' . $minimo . ' px.';
        }
        return null;
    }

    /** @return resource|\GdImage|false */
    private static function abrir(array $archivo)
    {
        $contenido = @file_get_contents((string) $archivo['tmp_name']);
        if ($contenido === false) {
            return false;
        }
        $imagen = @imagecreatefromstring($contenido);
        if ($imagen === false) {
            return false;
        }
        $orientacion = 1;
        if (function_exists('exif_read_data')) {
            $exif = @exif_read_data((string) $archivo['tmp_name']);
            if (is_array($exif) && isset($exif['Orientation'])) {
                $orientacion = (int) $exif['Orientation'];
            }
        }
        if (in_array($orientacion, [3, 6, 8], true)) {
            $angulo = $orientacion === 3 ? 180 : ($orientacion === 6 ? -90 : 90);
            $rotada = imagerotate($imagen, $angulo, 0);
            if ($rotada !== false) {
                imagedestroy($imagen);
                $imagen = $rotada;
            }
        }
        return $imagen;
    }

    private static function prepararDirectorio(string $carpeta): ?string
    {
        $directorio = dirname(__DIR__, 2) . '/public/' . trim($carpeta, '/');
        if (!is_dir($directorio) && !mkdir($directorio, 0775, true) && !is_dir($directorio)) {
            return null;
        }
        return $directorio;
    }

    /**
     * Guarda una portada recortada al centro en proporción 16:10 y la re-codifica a JPEG.
     * @return array{ok:bool,ruta:?string,error:?string}
     */
    public static function guardarPortada(array $archivo, string $carpeta, string $nombre): array
    {
        if (($archivo['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return ['ok' => false, 'ruta' => null, 'error' => null];
        }
        $error = self::validar($archivo, 200);
        if ($error !== null) {
            return ['ok' => false, 'ruta' => null, 'error' => $error];
        }
        $imagen = self::abrir($archivo);
        if ($imagen === false) {
            return ['ok' => false, 'ruta' => null, 'error' => 'No pudimos leer la imagen. Intenta con otra foto.'];
        }
        $ancho = imagesx($imagen);
        $alto = imagesy($imagen);
        $ratio = 16 / 10;

        if ($ancho / $alto > $ratio) {
            $cropAlto = $alto;
            $cropAncho = (int) round($alto * $ratio);
            $srcX = (int) round(($ancho - $cropAncho) / 2);
            $srcY = 0;
        } else {
            $cropAncho = $ancho;
            $cropAlto = (int) round($ancho / $ratio);
            $srcX = 0;
            $srcY = (int) round(($alto - $cropAlto) / 2);
        }

        $salidaAncho = 1600;
        $salidaAlto = 1000;
        $destino = imagecreatetruecolor($salidaAncho, $salidaAlto);
        imagefill($destino, 0, 0, imagecolorallocate($destino, 255, 255, 255));
        imagecopyresampled($destino, $imagen, 0, 0, $srcX, $srcY, $salidaAncho, $salidaAlto, $cropAncho, $cropAlto);
        imagedestroy($imagen);

        $directorio = self::prepararDirectorio($carpeta);
        if ($directorio === null) {
            imagedestroy($destino);
            return ['ok' => false, 'ruta' => null, 'error' => 'No pudimos guardar la imagen. Escríbenos.'];
        }
        $rutaRelativa = trim($carpeta, '/') . '/' . $nombre . '.jpg';
        $archivoFinal = $directorio . '/' . $nombre . '.jpg';
        $guardado = imagejpeg($destino, $archivoFinal, 84);
        imagedestroy($destino);
        if (!$guardado) {
            return ['ok' => false, 'ruta' => null, 'error' => 'No pudimos guardar la imagen.'];
        }
        @chmod($archivoFinal, 0640);
        return ['ok' => true, 'ruta' => $rutaRelativa, 'error' => null];
    }

    /**
     * Guarda un logo PNG con transparencia, ajustado a un lienzo de 600×600.
     * @return array{ok:bool,ruta:?string,error:?string}
     */
    public static function guardarLogo(array $archivo, string $carpeta, string $nombre): array
    {
        if (($archivo['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return ['ok' => false, 'ruta' => null, 'error' => null];
        }
        $error = self::validar($archivo, 64);
        if ($error !== null) {
            return ['ok' => false, 'ruta' => null, 'error' => $error];
        }
        $imagen = self::abrir($archivo);
        if ($imagen === false) {
            return ['ok' => false, 'ruta' => null, 'error' => 'No pudimos leer el logo. Intenta con otra imagen.'];
        }
        $ancho = imagesx($imagen);
        $alto = imagesy($imagen);
        $escala = min(1, 560 / max($ancho, $alto));
        $nuevoAncho = max(1, (int) round($ancho * $escala));
        $nuevoAlto = max(1, (int) round($alto * $escala));

        $destino = imagecreatetruecolor(600, 600);
        imagealphablending($destino, false);
        imagesavealpha($destino, true);
        imagefill($destino, 0, 0, imagecolorallocatealpha($destino, 255, 255, 255, 127));
        $x = (int) round((600 - $nuevoAncho) / 2);
        $y = (int) round((600 - $nuevoAlto) / 2);
        imagecopyresampled($destino, $imagen, $x, $y, 0, 0, $nuevoAncho, $nuevoAlto, $ancho, $alto);
        imagedestroy($imagen);

        $directorio = self::prepararDirectorio($carpeta);
        if ($directorio === null) {
            imagedestroy($destino);
            return ['ok' => false, 'ruta' => null, 'error' => 'No pudimos guardar el logo. Escríbenos.'];
        }
        $rutaRelativa = trim($carpeta, '/') . '/' . $nombre . '.png';
        $archivoFinal = $directorio . '/' . $nombre . '.png';
        imagesavealpha($destino, true);
        $guardado = imagepng($destino, $archivoFinal);
        imagedestroy($destino);
        if (!$guardado) {
            return ['ok' => false, 'ruta' => null, 'error' => 'No pudimos guardar el logo.'];
        }
        @chmod($archivoFinal, 0640);
        return ['ok' => true, 'ruta' => $rutaRelativa, 'error' => null];
    }
}
