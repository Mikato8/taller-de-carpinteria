<?php
declare(strict_types=1);

namespace TallerAbierto\Core;

final class Foto
{
    private const MAX_BYTES = 8 * 1024 * 1024;
    private const MAX_PIXELES = 24000000;

    /** Devuelve un mensaje de error o null si el archivo es válido/ausente. */
    public static function validar(array $archivo): ?string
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
        if ($info[0] < 120 || $info[1] < 120) {
            return 'La imagen es muy pequeña. Usa una de al menos 120×120 px.';
        }
        return null;
    }

    /** @return array{ok:bool,ruta:?string,error:?string} */
    public static function guardar(array $archivo, string $carpeta, string $nombre): array
    {
        if (($archivo['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return ['ok' => false, 'ruta' => null, 'error' => null];
        }
        $error = self::validar($archivo);
        if ($error !== null) {
            return ['ok' => false, 'ruta' => null, 'error' => $error];
        }
        $contenido = @file_get_contents((string) $archivo['tmp_name']);
        $imagen = $contenido !== false ? @imagecreatefromstring($contenido) : false;
        if ($imagen === false) {
            return ['ok' => false, 'ruta' => null, 'error' => 'No pudimos leer la imagen. Intenta con otra foto.'];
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

        $ancho = imagesx($imagen);
        $alto = imagesy($imagen);
        $max = 1600;
        $escala = min(1, $max / max($ancho, $alto));
        $nuevoAncho = max(1, (int) round($ancho * $escala));
        $nuevoAlto = max(1, (int) round($alto * $escala));

        $destino = imagecreatetruecolor($nuevoAncho, $nuevoAlto);
        imagefill($destino, 0, 0, imagecolorallocate($destino, 255, 255, 255));
        imagecopyresampled($destino, $imagen, 0, 0, 0, 0, $nuevoAncho, $nuevoAlto, $ancho, $alto);

        $directorio = dirname(__DIR__, 2) . '/public/' . trim($carpeta, '/');
        if (!is_dir($directorio) && !mkdir($directorio, 0775, true) && !is_dir($directorio)) {
            imagedestroy($destino);
            imagedestroy($imagen);
            return ['ok' => false, 'ruta' => null, 'error' => 'No pudimos guardar la imagen. Escríbenos.'];
        }
        $rutaRelativa = trim($carpeta, '/') . '/' . $nombre . '.jpg';
        $archivoFinal = $directorio . '/' . $nombre . '.jpg';
        $guardado = imagejpeg($destino, $archivoFinal, 84);
        imagedestroy($destino);
        imagedestroy($imagen);
        if (!$guardado) {
            return ['ok' => false, 'ruta' => null, 'error' => 'No pudimos guardar la imagen.'];
        }
        @chmod($archivoFinal, 0640);
        return ['ok' => true, 'ruta' => $rutaRelativa, 'error' => null];
    }
}
