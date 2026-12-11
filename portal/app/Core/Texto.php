<?php
declare(strict_types=1);

namespace TallerAbierto\Core;

final class Texto
{
    public static function e(?string $valor): string
    {
        return htmlspecialchars((string) $valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function slug(string $texto): string
    {
        $texto = trim(mb_strtolower($texto, 'UTF-8'));
        $reemplazos = ['á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u','ü'=>'u','ñ'=>'n','à'=>'a','è'=>'e','ì'=>'i','ò'=>'o','ù'=>'u','â'=>'a','ê'=>'e','î'=>'i','ô'=>'o','û'=>'u','ç'=>'c'];
        $texto = strtr($texto, $reemplazos);
        $texto = preg_replace('/[^a-z0-9]+/', '-', $texto) ?? '';
        return trim($texto, '-') ?: 'taller';
    }

    public static function precio(?int $centavos, ?string $nota = null): string
    {
        if ($centavos === null || $centavos <= 0) {
            return 'A cotizar';
        }
        $formato = '$' . number_format($centavos / 100, 0, '.', ',');
        return $nota ? $formato . ' · ' . $nota : $formato;
    }

    public static function fecha(?string $iso): string
    {
        if (!$iso) {
            return '';
        }
        $ts = strtotime($iso);
        return $ts ? date('d/m/Y', $ts) : '';
    }
}
