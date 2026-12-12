<?php
declare(strict_types=1);

namespace TallerAbierto\Core;

final class Correo
{
    private static function plantilla(string $titulo, string $cuerpo, string $pie = ''): string
    {
        $e = static fn (?string $s): string => htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        return '<div style="background:#F6EFE3;padding:32px 20px;font-family:Archivo,Arial,sans-serif;color:#211C16">'
            . '<div style="max-width:560px;margin:0 auto;background:#FCF8EF;border:1.5px solid #211C16;padding:28px">'
            . '<p style="font-family:ui-monospace,Menlo,monospace;font-size:10px;letter-spacing:.18em;text-transform:uppercase;color:#B2451E;margin:0 0 10px">TallerAbierto.mx</p>'
            . '<h1 style="font-family:Georgia,serif;font-weight:400;font-size:26px;line-height:1.15;margin:0 0 14px">' . $e($titulo) . '</h1>'
            . $cuerpo
            . ($pie !== '' ? '<p style="font-family:ui-monospace,Menlo,monospace;font-size:9px;color:#5A5044;margin-top:24px;border-top:1px solid #D6C6AC;padding-top:12px">' . $e($pie) . '</p>' : '')
            . '</div></div>';
    }

    private static function enviarA(string $destino, string $asunto, string $html): bool
    {
        $llave = Env::get('RESEND_API_KEY');
        $remitente = Env::get('MAIL_FROM', 'TallerAbierto <onboarding@resend.dev>');
        if (!$llave || !filter_var($destino, FILTER_VALIDATE_EMAIL)) {
            return false;
        }
        $payload = json_encode([
            'from' => $remitente,
            'to' => [$destino],
            'subject' => $asunto,
            'html' => $html,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $ch = curl_init('https://api.resend.com/emails');
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $llave,
                'Content-Type: application/json',
            ],
            CURLOPT_POSTFIELDS => $payload,
        ]);
        $respuesta = curl_exec($ch);
        $codigo = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if ($codigo < 200 || $codigo >= 300) {
            error_log('[tallerabierto][correo] HTTP ' . $codigo . ' ' . mb_substr((string) $respuesta, 0, 300));
            return false;
        }
        return true;
    }

    public static function admin(): ?string
    {
        return Env::get('MAIL_ADMIN', 'mvz.armando@gmail.com');
    }

    /** Aviso al admin cuando entra una solicitud de alta. */
    public static function avisarAlta(array $taller): void
    {
        $admin = self::admin();
        if ($admin === null) {
            return;
        }
        $cuerpo = '<p style="color:#5A5044;line-height:1.6;margin:0 0 14px">Entró un taller nuevo y está pendiente de revisión.</p>'
            . '<table style="width:100%;border-collapse:collapse;font-size:14px">'
            . '<tr><td style="padding:8px 0;border-bottom:1px solid #D6C6AC;color:#5A5044;width:34%">Taller</td><td style="padding:8px 0;border-bottom:1px solid #D6C6AC"><b>' . htmlspecialchars((string) $taller['nombre'], ENT_QUOTES, 'UTF-8') . '</b></td></tr>'
            . '<tr><td style="padding:8px 0;border-bottom:1px solid #D6C6AC;color:#5A5044">Oficio</td><td style="padding:8px 0;border-bottom:1px solid #D6C6AC">' . htmlspecialchars((string) ($taller['oficio'] ?? ''), ENT_QUOTES, 'UTF-8') . '</td></tr>'
            . '<tr><td style="padding:8px 0;border-bottom:1px solid #D6C6AC;color:#5A5044">Zona</td><td style="padding:8px 0;border-bottom:1px solid #D6C6AC">' . htmlspecialchars((string) $taller['colonia'] . ', ' . (string) $taller['municipio'], ENT_QUOTES, 'UTF-8') . '</td></tr>'
            . '<tr><td style="padding:8px 0;border-bottom:1px solid #D6C6AC;color:#5A5044">WhatsApp</td><td style="padding:8px 0;border-bottom:1px solid #D6C6AC">' . htmlspecialchars((string) ($taller['whatsapp'] ?? ''), ENT_QUOTES, 'UTF-8') . '</td></tr>'
            . '<tr><td style="padding:8px 0;border-bottom:1px solid #D6C6AC;color:#5A5044">Correo</td><td style="padding:8px 0;border-bottom:1px solid #D6C6AC">' . htmlspecialchars((string) ($taller['correo'] ?? '—'), ENT_QUOTES, 'UTF-8') . '</td></tr>'
            . '</table>'
            . '<p style="margin:20px 0 0"><a href="https://tallerabierto.mx/admin/talleres?estado=pendiente" style="display:inline-block;background:#211C16;color:#F6EFE3;text-decoration:none;padding:12px 18px;font-weight:bold">Revisar en el panel</a></p>';
        self::enviarA($admin, 'Nuevo taller por revisar: ' . (string) $taller['nombre'], self::plantilla('Nuevo taller por revisar', $cuerpo, 'Aviso automático del portal · TallerAbierto.mx'));
    }

    /** Aviso al admin cuando alguien pide contacto; copia al taller si tiene correo. */
    public static function avisarContacto(array $taller, array $contacto): void
    {
        $admin = self::admin();
        $cuerpo = '<p style="color:#5A5044;line-height:1.6;margin:0 0 14px">Alguien dejó sus datos para el taller <b>' . htmlspecialchars((string) $taller['nombre'], ENT_QUOTES, 'UTF-8') . '</b>.</p>'
            . '<table style="width:100%;border-collapse:collapse;font-size:14px">'
            . '<tr><td style="padding:8px 0;border-bottom:1px solid #D6C6AC;color:#5A5044;width:30%">Cliente</td><td style="padding:8px 0;border-bottom:1px solid #D6C6AC"><b>' . htmlspecialchars((string) $contacto['nombre'], ENT_QUOTES, 'UTF-8') . '</b></td></tr>'
            . '<tr><td style="padding:8px 0;border-bottom:1px solid #D6C6AC;color:#5A5044">Teléfono</td><td style="padding:8px 0;border-bottom:1px solid #D6C6AC"><a href="tel:' . htmlspecialchars((string) $contacto['telefono'], ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars((string) $contacto['telefono'], ENT_QUOTES, 'UTF-8') . '</a></td></tr>'
            . '<tr><td style="padding:8px 0;border-bottom:1px solid #D6C6AC;color:#5A5044">Mensaje</td><td style="padding:8px 0;border-bottom:1px solid #D6C6AC">' . nl2br(htmlspecialchars((string) ($contacto['mensaje'] ?: '—'), ENT_QUOTES, 'UTF-8')) . '</td></tr>'
            . '</table>';
        if ($admin !== null) {
            self::enviarA($admin, 'Solicitud de contacto: ' . (string) $taller['nombre'], self::plantilla('Nueva solicitud de contacto', $cuerpo, 'Aviso automático del portal · TallerAbierto.mx'));
        }
        $correoTaller = trim((string) ($taller['correo'] ?? ''));
        if ($correoTaller !== '' && filter_var($correoTaller, FILTER_VALIDATE_EMAIL)) {
            self::enviarA($correoTaller, 'Tienes una solicitud de contacto en TallerAbierto', self::plantilla('Tienes un cliente esperando', $cuerpo, 'Respondiste a una solicitud hecha en tallerabierto.mx'));
        }
    }
}
