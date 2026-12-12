<?php
$rutaCreditos = dirname(__DIR__, 1) . '/public/assets/oficios/creditos.json';
$creditos = is_file($rutaCreditos) ? json_decode((string) file_get_contents($rutaCreditos), true) : [];
$creditos = is_array($creditos) ? $creditos : [];
$porOficio = [];
foreach ($creditos as $c) {
    $porOficio[$c['oficio']][] = $c;
}
?>
<section class="pagina">
  <div class="wrap" style="max-width:900px">
    <p class="kicker">Créditos</p>
    <h1>Fotos, mapas y <em>licencias</em>.</h1>
    <p class="lead">Las fotos de oficios se usan con licencias libres (CC0 o CC BY) y se acreditan aquí. El mapa usa datos de OpenStreetMap.</p>

    <h2>Mapa</h2>
    <p>Mapa dibujado con <a href="https://leafletjs.com/" rel="noopener">Leaflet</a> (licencia BSD-2) y datos de <a href="https://www.openstreetmap.org/copyright" rel="noopener">OpenStreetMap</a> © colaboradores de OpenStreetMap, disponibles bajo la Open Database License (ODbL).</p>

    <h2>Fotos de oficios</h2>
    <?php foreach ($porOficio as $oficio => $fotos): ?>
      <h3><?= e(ucfirst($oficio)) ?></h3>
      <ul>
        <?php foreach ($fotos as $foto): ?>
          <li>
            <a href="<?= e($foto['origen'] ?? '#') ?>" rel="noopener"><?= e($foto['titulo'] ?: 'Foto') ?></a>
            — <?= e($foto['autor']) ?>
            · <?= e(strtoupper((string) $foto['licencia'])) ?>
            <?php if (!empty($foto['licencia_url'])): ?>(<a href="<?= e($foto['licencia_url']) ?>" rel="noopener">licencia</a>)<?php endif; ?>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endforeach; ?>

    <p class="nota">Si eres autor de una foto y quieres que la retiremos, escríbenos a <a href="mailto:informes@tallerabierto.mx">informes@tallerabierto.mx</a>.</p>
  </div>
</section>
