<?php
/** @var array<int,array<string,mixed>> $contactos */
?>
<section style="padding:clamp(28px,4vw,48px) 0">
  <div class="wrap">
    <p class="kicker">Solicitudes</p>
    <h1 style="font-size:clamp(30px,4vw,42px);margin:8px 0 6px">Solicitudes de contacto</h1>
    <p style="color:var(--suave);margin-bottom:18px;font-size:14.5px">Cada solicitud es un cliente que dejó nombre y teléfono para un taller. Contáctalo o pásale los datos al taller.</p>

    <?php if ($contactos === []): ?>
      <div class="vacio" style="padding:26px"><p>Todavía no hay solicitudes.</p></div>
    <?php else: ?>
      <table class="tabla">
        <thead><tr><th>Cliente</th><th>Teléfono</th><th>Mensaje</th><th>Taller</th><th>Fecha</th></tr></thead>
        <tbody>
        <?php foreach ($contactos as $contacto): ?>
          <tr>
            <td><b><?= e($contacto['nombre']) ?></b></td>
            <td><a href="tel:<?= e($contacto['telefono']) ?>"><?= e($contacto['telefono']) ?></a><br>
              <a class="mini" href="https://wa.me/52<?= e(preg_replace('/\D+/', '', (string) $contacto['telefono'])) ?>" target="_blank" rel="noopener">WhatsApp ↗</a></td>
            <td style="max-width:340px"><?= nl2br(e($contacto['mensaje'] ?: '—')) ?></td>
            <td><a href="/taller/<?= e($contacto['taller_slug']) ?>" target="_blank" rel="noopener"><?= e($contacto['taller']) ?></a></td>
            <td class="mini"><?= e(date('d/m/Y H:i', strtotime((string) $contacto['creado_en']))) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</section>
