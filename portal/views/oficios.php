<?php
/** @var array<int,array<string,mixed>> $oficios */
/** @var array<string,array{0:string,1:string}> $categorias */
/** @var string $q */
$grupos = agrupar_oficios($oficios);
?>
<section class="hero">
  <div class="wrap" style="display:block">
    <p class="kicker">Catálogo de oficios · México</p>
    <h1>Todos los oficios,<br><em>también el tuyo.</em></h1>
    <p class="lead"><?= count($oficios) ?> oficios ordenados por familia. Si el tuyo no está, puedes crearlo desde <a href="/publicar">publicar tu perfil</a>: lo revisamos y lo agregamos al catálogo.</p>
    <form class="search" action="/oficios" method="get" role="search" style="max-width:560px">
      <div class="search-field">
        <label for="q">Buscar un oficio</label>
        <input id="q" name="q" value="<?= e($q) ?>" placeholder="Azulejero, yesero, lavado de autos…">
      </div>
      <button class="btn solid big" type="submit">Buscar</button>
    </form>
    <div class="chips" style="margin-top:18px">
      <span>Familias</span>
      <?php foreach ($categorias as $clave => $meta): ?>
        <a href="#<?= e($clave) ?>"><?= e($meta[0]) ?></a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php if ($q !== ''): ?>
  <section class="resultados" style="padding-top:30px">
    <div class="wrap">
      <p class="conteo"><?= count($oficios) ?> resultado<?= count($oficios) === 1 ? '' : 's' ?> para “<?= e($q) ?>”</p>
      <?php if ($oficios === []): ?>
        <div class="vacio">
          <h3>No encontramos ese oficio.</h3>
          <p>Puedes crearlo tú: publica tu perfil y lo agregamos al catálogo.</p>
          <p style="margin-top:14px"><a class="btn" href="/publicar">Crear mi oficio</a></p>
        </div>
      <?php else: ?>
        <div class="oficios-grid">
          <?php foreach ($oficios as $oficio): ?>
            <a class="oficio" href="/oficios/<?= e($oficio['slug']) ?>">
              <h3><?= e($oficio['nombre']) ?></h3>
              <p><?= e($oficio['descripcion']) ?></p>
              <span class="count"><?= (int) $oficio['talleres'] ?> maestros</span>
            </a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </section>
<?php else: ?>
  <?php foreach ($categorias as $clave => $meta): ?>
    <?php if (empty($grupos[$clave])) continue; ?>
    <section id="<?= e($clave) ?>">
      <div class="wrap">
        <div class="sec-head">
          <p class="kicker"><?= e($meta[1]) ?></p>
          <h2><?= e($meta[0]) ?></h2>
          <p class="sec-sub"><?= count($grupos[$clave]) ?> oficios.</p>
        </div>
        <div class="oficios-grid">
          <?php foreach ($grupos[$clave] as $oficio): ?>
            <a class="oficio" href="/oficios/<?= e($oficio['slug']) ?>">
              <h3><?= e($oficio['nombre']) ?></h3>
              <p><?= e($oficio['descripcion']) ?></p>
              <span class="count"><?= (int) $oficio['talleres'] ?> maestros</span>
            </a>
          <?php endforeach; ?>
        </div>
      </div>
    </section>
  <?php endforeach; ?>
<?php endif; ?>

<section class="cta">
  <div class="wrap">
    <div>
      <h2>¿Tu oficio no aparece?</h2>
      <p>No te encajamos en ocho categorías. Publica tu perfil, escribe tu oficio y lo revisamos para sumarlo al catálogo.</p>
    </div>
    <a class="btn solid big" href="/publicar">Crear mi oficio</a>
  </div>
</section>
