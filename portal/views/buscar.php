<?php
/** @var array<int,array<string,mixed>> $oficios */
/** @var array<int,array<string,mixed>> $resultados */
/** @var string $q */
/** @var string $oficio */
/** @var string $colonia */
/** @var bool $verificados */
?>
<section class="buscar-head">
  <div class="wrap">
    <p class="kicker">Buscar talleres</p>
    <h1><?= $q !== '' ? 'Resultados para “' . e($q) . '”' : 'Encuentra un taller cerca de ti' ?></h1>
    <form class="filtros" action="/buscar" method="get" role="search">
      <div class="campo">
        <label for="q">Qué necesitas</label>
        <input id="q" name="q" value="<?= e($q) ?>" placeholder="Reja, clóset, fuga…">
      </div>
      <div class="campo">
        <label for="oficio">Oficio</label>
        <select id="oficio" name="oficio">
          <option value="">Todos</option>
          <?php foreach ($oficios as $o): ?>
            <option value="<?= e($o['slug']) ?>"<?= $oficio === $o['slug'] ? ' selected' : '' ?>><?= e($o['nombre']) ?> (<?= (int) $o['talleres'] ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="campo">
        <label for="colonia">Colonia o municipio</label>
        <input id="colonia" name="colonia" value="<?= e($colonia) ?>" placeholder="Doctores, Chapalita, Zapopan…">
      </div>
      <label class="check"><input type="checkbox" name="verificados" value="1"<?= $verificados ? ' checked' : '' ?>> Solo verificados</label>
      <button class="btn solid" type="submit">Filtrar</button>
    </form>
  </div>
</section>

<section class="resultados">
  <div class="wrap">
    <p class="conteo"><?= count($resultados) ?> taller<?= count($resultados) === 1 ? '' : 'es' ?> encontrado<?= count($resultados) === 1 ? '' : 's' ?><?= $oficio !== '' ? ' · ' . e($oficio) : '' ?><?= $colonia !== '' ? ' · ' . e($colonia) : '' ?></p>
    <?php if ($resultados === []): ?>
      <div class="vacio">
        <h3>Todavía no hay talleres con ese filtro.</h3>
        <p>Prueba con otro oficio o colonia. Los talleres nuevos se publican cada semana.</p>
        <p style="margin-top:14px"><a class="btn" href="/publicar">Publicar mi taller</a></p>
      </div>
    <?php else: ?>
      <div class="cards">
        <?php foreach ($resultados as $taller): ?>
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
  </div>
</section>
