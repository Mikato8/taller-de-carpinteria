<?php
/** @var array<string,mixed> $oficio */
/** @var array<int,array<string,mixed>> $talleres */
/** @var array<int,array<string,mixed>> $oficios */
?>
<section class="hero">
  <div class="wrap" style="display:block">
    <p class="miga"><a href="/">Inicio</a> / <?= e($oficio['nombre']) ?></p>
    <p class="kicker">Oficio</p>
    <h1 style="font-size:clamp(38px,5vw,64px);margin:12px 0 14px"><?= e($oficio['nombre']) ?><br><em>en Guadalajara.</em></h1>
    <p class="lead"><?= e($oficio['descripcion']) ?>. Talleres con precio desde, colonia y contacto directo. <?= (int) $oficio['talleres'] ?> talleres publicados.</p>
    <div class="chips">
      <span>Otros oficios</span>
      <?php foreach (array_slice($oficios, 0, 6) as $otro): ?>
        <?php if ($otro['slug'] !== $oficio['slug']): ?>
          <a href="/oficios/<?= e($otro['slug']) ?>"><?= e($otro['nombre']) ?></a>
        <?php endif; ?>
      <?php endforeach; ?>
    </div>
    <p style="margin-top:22px"><a class="btn solid" href="/publicar">Publicar mi taller</a></p>
  </div>
</section>

<section>
  <div class="wrap">
    <div class="sec-head">
      <p class="kicker">Talleres de <?= e($oficio['nombre']) ?></p>
      <h2>Elige por zona, precio y verificación.</h2>
    </div>
    <?php if ($talleres === []): ?>
      <div class="vacio">
        <h3>Todavía no hay talleres publicados de este oficio.</h3>
        <p>Sé el primero: publica tu taller y lo verificamos a mano.</p>
        <p style="margin-top:14px"><a class="btn" href="/publicar">Publicar mi taller</a></p>
      </div>
    <?php else: ?>
      <div class="cards">
        <?php foreach ($talleres as $taller): ?>
          <article class="ficha">
            <div class="ficha-top">
              <span class="oficio-tag"><?= e($taller['oficio']) ?></span>
              <?php if ($taller['verificado']): ?><span class="sello">Taller verificado</span><?php endif; ?>
            </div>
            <div class="ficha-body">
              <h3><a href="/taller/<?= e($taller['slug']) ?>" style="text-decoration:none"><?= e($taller['nombre']) ?></a></h3>
              <p class="lugar"><?= e($taller['colonia']) ?>, <?= e($taller['municipio']) ?></p>
              <p class="desc"><?= e($taller['descripcion']) ?></p>
              <div class="rating"><b><?= number_format((float) $taller['rating'], 1) ?></b><span><span class="stars"><?= estrellas((float) $taller['rating']) ?></span><br><?= (int) $taller['resenas_count'] ?> reseñas</span></div>
            </div>
            <div class="ficha-foot">
              <div class="precio">Desde<b><?= e(precio($taller['precio_desde_centavos'] !== null ? (int) $taller['precio_desde_centavos'] : null)) ?></b></div>
              <a class="btn" href="/taller/<?= e($taller['slug']) ?>">Ver ficha</a>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
    <p class="nota">Los perfiles de demostración están marcados en su ficha. Los talleres reales aparecen al verificarse.</p>
  </div>
</section>
