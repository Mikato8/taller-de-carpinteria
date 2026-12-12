<?php
/** @var array<string,mixed> $taller */
/** @var array<string,mixed> $resumen */
/** @var array<int,array<string,mixed>> $contactos */
/** @var array<int,array<string,mixed>> $resenas */
$nombre = trim((string) ($taller['responsable'] ?? '')) !== '' ? $taller['responsable'] : $taller['nombre'];
$completo = 0;
$correoOk = !empty($taller['correo_verificado_en']);
foreach ([
    trim((string) ($taller['descripcion'] ?? '')) !== '',
    trim((string) ($taller['foto'] ?? '')) !== '',
    trim((string) ($taller['whatsapp'] ?? '')) !== '',
    trim((string) ($taller['horario'] ?? '')) !== '',
    !empty($taller['precio_desde_centavos']),
    !empty($taller['anos_experiencia']),
    $correoOk,
] as $ok) { if ($ok) $completo++; }
$pct = (int) round($completo / 7 * 100);
?>
<div class="panel-cabecera">
  <div>
    <p class="kicker">Resumen</p>
    <h1>Hola, <?= e(explode(' ', (string) $nombre)[0]) ?>.</h1>
    <p>Esto es lo que está pasando con tu perfil de <?= e(strtolower((string) $taller['oficio'])) ?> en <?= e($taller['colonia']) ?>.</p>
  </div>
  <a class="btn solid" href="/panel/solicitudes">Ver solicitudes</a>
</div>

<?php if (!$correoOk): ?>
  <div class="p-card" style="margin-bottom:16px;border-color:#BBD8F1;background:var(--azul-claro)">
    <div class="p-card-head"><h2>Activa tu perfil</h2></div>
    <p style="font-size:13.5px;color:var(--suave);margin-bottom:10px">Todavía no confirmas tu correo <b><?= e((string) $taller['correo']) ?></b>. Al confirmarlo, tu perfil se publica y empiezas a recibir solicitudes.</p>
    <form method="post" action="/panel/reenviar-verificacion">
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
      <button class="btn solid" type="submit">Reenviar enlace de activación</button>
    </form>
  </div>
<?php endif; ?>

<div class="p-stats">
  <div class="p-stat"><span class="p-stat-n"><?= (int) $resumen['vistas'] ?></span><span class="p-stat-l">Vistas del perfil</span></div>
  <div class="p-stat"><span class="p-stat-n"><?= (int) $resumen['nuevas'] ?></span><span class="p-stat-l">Solicitudes nuevas</span></div>
  <div class="p-stat"><span class="p-stat-n"><?= (int) $resumen['resenas'] ?></span><span class="p-stat-l">Reseñas</span></div>
  <div class="p-stat"><span class="p-stat-n"><?= number_format((float) $resumen['promedio'], 1) ?></span><span class="p-stat-l">Calificación</span></div>
</div>

<div class="panel-grid">
  <section class="p-card">
    <div class="p-card-head">
      <h2>Solicitudes recientes</h2>
      <a href="/panel/solicitudes">Ver todas</a>
    </div>
    <?php if ($contactos === []): ?>
      <p class="p-vacio">Todavía no hay solicitudes. Comparte tu perfil con tus clientes para empezar.</p>
    <?php else: ?>
      <ul class="p-lista">
        <?php foreach ($contactos as $c): ?>
          <li>
            <div>
              <b><?= e($c['nombre']) ?></b>
              <span><?= e(mb_substr((string) ($c['mensaje'] ?: 'Sin mensaje'), 0, 90)) ?></span>
            </div>
            <div class="p-lista-der">
              <span class="pill <?= e($c['estado']) ?>"><?= e($c['estado']) ?></span>
              <small><?= e(fecha_mes($c['creado_en'])) ?></small>
            </div>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>

  <section class="p-card">
    <div class="p-card-head"><h2>Tu perfil</h2><a href="/panel/perfil">Editar</a></div>
    <div class="p-progreso">
      <div class="p-barra"><span style="width:<?= $pct ?>%"></span></div>
      <p><b><?= $pct ?>%</b> completo. Los perfiles completos reciben más solicitudes.</p>
    </div>
    <ul class="p-check">
      <li class="<?= trim((string) ($taller['descripcion'] ?? '')) !== '' ? 'ok' : '' ?>">Descripción de tu oficio</li>
      <li class="<?= trim((string) ($taller['foto'] ?? '')) !== '' ? 'ok' : '' ?>">Foto de portada</li>
      <li class="<?= trim((string) ($taller['whatsapp'] ?? '')) !== '' ? 'ok' : '' ?>">WhatsApp de contacto</li>
      <li class="<?= trim((string) ($taller['horario'] ?? '')) !== '' ? 'ok' : '' ?>">Horario de atención</li>
      <li class="<?= !empty($taller['precio_desde_centavos']) ? 'ok' : '' ?>">Precio desde</li>
      <li class="<?= !empty($taller['anos_experiencia']) ? 'ok' : '' ?>">Años de oficio</li>
      <li class="<?= $correoOk ? 'ok' : '' ?>">Correo confirmado</li>
    </ul>
    <a class="btn" href="/panel/perfil" style="margin-top:12px">Completar perfil</a>
  </section>
</div>

<section class="p-card" style="margin-top:18px">
  <div class="p-card-head"><h2>Últimas reseñas</h2><a href="/panel/resenas">Ver todas</a></div>
  <?php if ($resenas === []): ?>
    <p class="p-vacio">Aún no tienes reseñas. Se publican después de un trabajo confirmado.</p>
  <?php else: ?>
    <?php foreach ($resenas as $r): ?>
      <div class="p-resena">
        <div class="p-resena-top"><b><?= e($r['autor_nombre']) ?></b><span class="stars"><?= estrellas((float) $r['calificacion']) ?></span><small><?= e(fecha_mes($r['creado_en'])) ?></small></div>
        <p><?= e($r['texto']) ?></p>
        <?php if (!empty($r['respuesta'])): ?><div class="p-respuesta"><b>Tu respuesta:</b> <?= e($r['respuesta']) ?></div><?php else: ?><a class="p-link" href="/panel/resenas">Responder</a><?php endif; ?>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</section>
