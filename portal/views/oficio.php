<?php
/** @var array<string,mixed> $oficio */
/** @var array<int,array<string,mixed>> $talleres */
/** @var array<int,array<string,mixed>> $oficios */
?>
<section class="hero">
  <div class="wrap" style="display:block">
    <p class="miga"><a href="/">Inicio</a> / <?= e($oficio['nombre']) ?></p>
    <p class="kicker">Oficio</p>
    <h1 style="font-size:clamp(38px,5vw,64px);margin:12px 0 14px"><?= e($oficio['nombre']) ?><br><em>en México.</em></h1>
    <p class="lead"><?= e($oficio['descripcion']) ?>. Maestros con precio desde, colonia y contacto directo. Hoy con cobertura inicial en Guadalajara y sumando ciudades de todo México. <?= (int) $oficio['talleres'] ?> perfiles publicados.</p>
    <div class="chips">
      <span>Otros oficios</span>
      <?php foreach (array_slice($oficios, 0, 6) as $otro): ?>
        <?php if ($otro['slug'] !== $oficio['slug']): ?>
          <a href="/oficios/<?= e($otro['slug']) ?>"><?= e($otro['nombre']) ?></a>
        <?php endif; ?>
      <?php endforeach; ?>
    </div>
    <p style="margin-top:22px"><a class="btn solid" href="/publicar">Publicar mi perfil</a></p>
  </div>
</section>

<section>
  <div class="wrap">
    <div class="sec-head">
      <p class="kicker">Maestros de <?= e($oficio['nombre']) ?></p>
      <h2>Elige por zona, precio y verificación.</h2>
    </div>
    <?php if ($talleres === []): ?>
      <div class="vacio">
        <h3>Todavía no hay maestros publicados de este oficio.</h3>
        <p>Sé el primero: publica tu perfil y lo verificamos a mano.</p>
        <p style="margin-top:14px"><a class="btn" href="/publicar">Publicar mi perfil</a></p>
      </div>
    <?php else: ?>
      <div class="cards">
        <?php foreach ($talleres as $taller): ?>
          <?php require __DIR__ . '/parciales/maestro-card.php'; ?>
        <?php endforeach; ?>
      </div>
      <p class="nota">Los perfiles marcados como ejemplo son ilustrativos. Los maestros reales aparecen al verificarse.</p>
    <?php endif; ?>
  </div>
</section>
