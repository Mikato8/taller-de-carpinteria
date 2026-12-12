<?php
/** @var array<string,mixed> $taller */
$foto = foto_url($taller['foto'] ?? null);
$nombrePersona = trim((string) ($taller['responsable'] ?? '')) !== '' ? $taller['responsable'] : $taller['nombre'];
$colores = ['', 'barro', 'laton'];
$color = $colores[((int) ($taller['id'] ?? 0)) % 3];
?>
<a class="perfil-card" href="/taller/<?= e($taller['slug']) ?>">
  <div class="cover-wrap">
    <?php if ($foto): ?>
      <img class="cover" src="<?= e($foto) ?>" alt="<?= e($taller['oficio']) ?>: <?= e($taller['nombre']) ?>" loading="lazy" decoding="async" width="640" height="400" onerror="this.onerror=null;this.src='/assets/og.png'">
    <?php else: ?>
      <div class="cover-ph"><?= e(iniciales((string) $nombrePersona)) ?></div>
    <?php endif; ?>
    <span class="tag-oficio"><?= e($taller['oficio']) ?></span>
    <?php if (!empty($taller['es_demo'])): ?><span class="sello chico sello-mini demo">Ejemplo</span><?php elseif ($taller['verificado']): ?><span class="sello chico sello-mini">Verificado</span><?php endif; ?>
    <span class="avatar avatar-cover <?= e($color) ?>" aria-hidden="true"><?= e(iniciales((string) $nombrePersona)) ?></span>
  </div>
  <div class="cuerpo">
    <h3><?= e($nombrePersona) ?></h3>
    <p class="rol"><?= e($taller['oficio']) ?><?= $taller['nombre'] !== $nombrePersona ? ' · ' . e($taller['nombre']) : '' ?></p>
    <p class="lugar"><?= e($taller['colonia']) ?>, <?= e($taller['municipio']) ?></p>
    <div class="rating">
      <b><?= number_format((float) $taller['rating'], 1) ?></b>
      <span><span class="stars"><?= estrellas((float) $taller['rating']) ?></span><br><?= (int) $taller['resenas_count'] ?> reseñas</span>
    </div>
    <div class="meta-perfil">
      <?php if (!empty($taller['anos_experiencia'])): ?><span><?= (int) $taller['anos_experiencia'] ?> años de oficio</span><?php endif; ?>
      <?php if (!empty($taller['respuesta_min'])): ?><span>Responde <?= e(minutos_legibles((int) $taller['respuesta_min'])) ?></span><?php endif; ?>
      <?php if (!empty($taller['es_demo'])): ?><span>Perfil de ejemplo</span><?php endif; ?>
    </div>
    <div class="pie">
      <div class="precio">Desde<b><?= e(precio($taller['precio_desde_centavos'] !== null ? (int) $taller['precio_desde_centavos'] : null)) ?></b></div>
      <span class="btn">Ver perfil</span>
    </div>
  </div>
</a>
