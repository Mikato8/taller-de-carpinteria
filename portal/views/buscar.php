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
    <p class="kicker">Buscar maestros</p>
    <h1><?= $q !== '' ? 'Resultados para “' . e($q) . '”' : 'Encuentra un maestro cerca de ti' ?></h1>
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
    <p class="conteo"><?= count($resultados) ?> maestro<?= count($resultados) === 1 ? '' : 's' ?> encontrado<?= count($resultados) === 1 ? '' : 's' ?><?= $oficio !== '' ? ' · ' . e($oficio) : '' ?><?= $colonia !== '' ? ' · ' . e($colonia) : '' ?></p>
    <?php if ($resultados === []): ?>
      <div class="vacio">
        <h3>Todavía no hay maestros con ese filtro.</h3>
        <p>Prueba con otro oficio o colonia. Los perfiles nuevos se publican cada semana.</p>
        <p style="margin-top:14px"><a class="btn" href="/publicar">Publicar mi perfil</a></p>
      </div>
    <?php else: ?>
      <div class="cards">
        <?php foreach ($resultados as $taller): ?>
          <?php require __DIR__ . '/parciales/maestro-card.php'; ?>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>
