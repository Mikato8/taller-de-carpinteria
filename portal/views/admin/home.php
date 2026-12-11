<?php
/** @var array{pendientes:int,publicados:int,contactos:int,resenas:int} $stats */
/** @var array<int,array<string,mixed>> $pendientes */
/** @var array<int,array<string,mixed>> $contactos */
/** @var string $csrf */
?>
<section style="padding:clamp(28px,4vw,48px) 0">
  <div class="wrap">
    <p class="kicker">Panel</p>
    <h1 style="font-size:clamp(30px,4vw,42px);margin:8px 0 18px">Lo que necesita tu atención</h1>

    <div class="stats">
      <div class="stat"><span class="n"><?= (int) $stats['pendientes'] ?></span><span class="l">Talleres por revisar</span></div>
      <div class="stat"><span class="n"><?= (int) $stats['publicados'] ?></span><span class="l">Talleres publicados</span></div>
      <div class="stat"><span class="n"><?= (int) $stats['contactos'] ?></span><span class="l">Solicitudes de contacto</span></div>
      <div class="stat"><span class="n"><?= (int) $stats['resenas'] ?></span><span class="l">Reseñas</span></div>
    </div>

    <div style="display:flex;justify-content:space-between;align-items:baseline;gap:14px;margin:34px 0 10px;flex-wrap:wrap">
      <h2 style="font-size:24px">Altas pendientes</h2>
      <a class="btn" href="/admin/talleres?estado=pendiente" style="padding:8px 12px;font-size:13px">Ver todas</a>
    </div>
    <?php if ($pendientes === []): ?>
      <div class="vacio" style="padding:22px"><p>No hay altas pendientes. Cuando alguien publique su taller, aparecerá aquí.</p></div>
    <?php else: ?>
      <table class="tabla">
        <thead><tr><th>Taller</th><th>Oficio</th><th>Zona</th><th>Teléfono</th><th>Acciones</th></tr></thead>
        <tbody>
        <?php foreach ($pendientes as $taller): ?>
          <tr>
            <td><b><?= e($taller['nombre']) ?></b><br><span class="mini"><?= e($taller['slug']) ?></span></td>
            <td><?= e($taller['oficio']) ?></td>
            <td><?= e($taller['colonia']) ?>, <?= e($taller['municipio']) ?></td>
            <td class="mini"><?= e($taller['whatsapp'] ?: '—') ?></td>
            <td class="acciones">
              <form method="post" action="/admin/talleres/<?= (int) $taller['id'] ?>/estado">
                <input type="hidden" name="csrf" value="<?= e($csrf) ?>"><input type="hidden" name="estado" value="publicado">
                <button class="btn-chico ok" type="submit">Publicar</button>
              </form>
              <form method="post" action="/admin/talleres/<?= (int) $taller['id'] ?>/estado">
                <input type="hidden" name="csrf" value="<?= e($csrf) ?>"><input type="hidden" name="estado" value="rechazado">
                <button class="btn-chico no" type="submit">Rechazar</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>

    <div style="display:flex;justify-content:space-between;align-items:baseline;gap:14px;margin:34px 0 10px;flex-wrap:wrap">
      <h2 style="font-size:24px">Últimas solicitudes</h2>
      <a class="btn" href="/admin/contactos" style="padding:8px 12px;font-size:13px">Ver todas</a>
    </div>
    <?php if ($contactos === []): ?>
      <div class="vacio" style="padding:22px"><p>Todavía no hay solicitudes de contacto.</p></div>
    <?php else: ?>
      <table class="tabla">
        <thead><tr><th>Cliente</th><th>Teléfono</th><th>Taller</th><th>Fecha</th></tr></thead>
        <tbody>
        <?php foreach ($contactos as $contacto): ?>
          <tr>
            <td><b><?= e($contacto['nombre']) ?></b></td>
            <td class="mini"><a href="tel:<?= e($contacto['telefono']) ?>"><?= e($contacto['telefono']) ?></a></td>
            <td><a href="/taller/<?= e($contacto['taller_slug']) ?>"><?= e($contacto['taller']) ?></a></td>
            <td class="mini"><?= e(date('d/m/Y H:i', strtotime((string) $contacto['creado_en']))) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</section>
