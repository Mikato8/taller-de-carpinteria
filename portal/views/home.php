<?php
/** @var array<int,array<string,mixed>> $oficios */
/** @var array<int,array<string,mixed>> $destacados */
/** @var array<int,array<string,mixed>> $mapaTalleres */
/** @var int $total */
?>
<section class="hero">
  <div class="wrap hero-grid">
    <div>
      <p class="kicker">Directorio de oficios · México</p>
      <h1>El oficio que buscas,<br><em>en la colonia donde vives.</em></h1>
      <p class="lead">Maestros herreros, carpinteros, electricistas y panaderos con verificación por niveles: correo confirmado, identidad y domicilio revisados cuando aplica. Contacto directo y sin comisiones para quien busca.</p>
      <form class="search" action="/buscar" method="get" role="search">
        <div class="search-field">
          <label for="q">¿Qué necesitas?</label>
          <input id="q" name="q" placeholder="Una reja de 2.4 metros, un clóset a medida…" value="">
        </div>
        <div class="search-field medio">
          <label for="oficio">Oficio</label>
          <select id="oficio" name="oficio">
            <option value="">Todos los oficios</option>
            <?php foreach ($oficios as $oficio): ?>
              <option value="<?= e($oficio['slug']) ?>"><?= e($oficio['nombre']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <button class="btn solid big" type="submit">Buscar</button>
      </form>
      <div class="chips">
        <span>Más buscado</span>
        <?php foreach (array_slice($oficios, 0, 5) as $oficio): ?>
          <a href="/oficios/<?= e($oficio['slug']) ?>"><?= e($oficio['nombre']) ?></a>
        <?php endforeach; ?>
      </div>
      <div class="hero-badges">
        <span>Verificación por niveles</span>
        <span>Reseñas con trabajo</span>
        <span>0% comisión al cliente</span>
      </div>
      <div class="trustline">
        <span class="stamp-mini">Oficio<br>revisado</span>
        <span><b><?= (int) $total ?> maestros publicados</b> · cobertura nacional · sumando ciudades</span>
      </div>
    </div>
    <aside class="mapa" aria-label="Mapa de maestros cerca de ti">
      <div id="mapa-home" class="mapa-mapa"></div>
      <div class="mapa-pie">
        <span>México · cobertura nacional</span>
        <span class="mapa-pie-nota">Mapa libre · OpenStreetMap</span>
      </div>
    </aside>
  </div>
</section>

<section class="trust-strip">
  <div class="wrap">
    <div class="trust-item"><span class="ic">1:1</span><div><b>Verificación por niveles</b><span>Correo, identidad, domicilio y referencias. Cada perfil dice qué tiene.</span></div></div>
    <div class="trust-item"><span class="ic">★</span><div><b>Reseñas con trabajo</b><span>Solo después de una solicitud de contacto. Con fecha y respuesta del maestro.</span></div></div>
    <div class="trust-item"><span class="ic">$</span><div><b>Sin comisión al cliente</b><span>Buscar y contactar es gratis. El trato es directo con el maestro.</span></div></div>
  </div>
</section>

<section id="oficios">
  <div class="wrap">
    <div class="sec-head">
      <p class="kicker">01 · Los oficios</p>
      <h2>Un índice de lo que se hace con las manos.</h2>
      <p class="sec-sub">Cada oficio tiene su directorio. Los que faltan los pide la comunidad y se agregan cuando podemos verificarlos.</p>
    </div>
    <?php
      $oficiosHome = array_values(array_filter($oficios, fn (array $o): bool => (int) $o['talleres'] > 0));
      $oficiosHome = array_slice($oficiosHome !== [] ? $oficiosHome : $oficios, 0, 8);
    ?>
    <div class="oficios-grid">
      <?php foreach ($oficiosHome as $i => $oficio): ?>
        <a class="oficio" href="/oficios/<?= e($oficio['slug']) ?>">
          <span class="n"><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
          <h3><?= e($oficio['nombre']) ?></h3>
          <p><?= e($oficio['descripcion']) ?></p>
          <span class="count"><?= (int) $oficio['talleres'] ?> maestros</span>
        </a>
      <?php endforeach; ?>
    </div>
    <p style="margin-top:20px"><a class="btn" href="/oficios">Ver los <?= count($oficios) ?> oficios</a></p>
  </div>
</section>

<section>
  <div class="wrap">
    <div class="sec-head">
      <p class="kicker">02 · Maestros</p>
      <h2>Gente de oficio, con nombre y colonia.</h2>
      <p class="sec-sub">Foto de su trabajo, años de oficio, tiempo de respuesta y verificación visible. Compara antes de escribir.</p>
    </div>
    <div class="cards cards-home">
      <?php foreach (array_slice($destacados, 0, 6) as $taller): ?>
        <?php require __DIR__ . '/parciales/maestro-card.php'; ?>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section>
  <div class="wrap">
    <div class="sec-head">
      <p class="kicker">03 · Cómo funciona</p>
      <h2>De buscar a contratar, sin intermediarios opacos.</h2>
    </div>
    <div class="pasos3">
      <div class="paso"><span class="n">01</span><h3>Busca por oficio</h3><p>Filtra por oficio y colonia. Mira precio desde, reseñas y verificación.</p></div>
      <div class="paso"><span class="n">02</span><h3>Pide contacto</h3><p>Déjanos tu nombre y WhatsApp. El maestro recibe la solicitud y te escribe.</p></div>
      <div class="paso"><span class="n">03</span><h3>Acuerda por escrito</h3><p>Alcance, anticipo, fecha y garantía. Todo claro antes de empezar.</p></div>
    </div>
  </div>
</section>

<section class="confianza-banda">
  <div class="wrap confianza-grid">
    <div>
      <p class="kicker">La confianza no se pide, se revisa</p>
      <h2>Así verificamos a cada maestro.</h2>
      <p class="sec-sub">No publicamos un sello sin haber revisado identidad, domicilio y referencias. Y te decimos exactamente qué falta cuando un perfil está a medias.</p>
      <p style="margin-top:18px"><a class="btn" href="/confianza">Ver el proceso completo</a></p>
    </div>
    <div class="confianza-lista">
      <div><b>01</b><span><b>Identidad</b>INE y teléfono verificados.</span></div>
      <div><b>02</b><span><b>Domicilio</b>Comprobante de la colonia donde trabaja.</span></div>
      <div><b>03</b><span><b>Oficio</b>Fotos de trabajos y dos referencias de clientes.</span></div>
      <div><b>04</b><span><b>Reseñas</b>Solo tras una solicitud de contacto real.</span></div>
    </div>
  </div>
</section>

<section>
  <div class="wrap">
    <div class="sec-head">
      <p class="kicker">04 · Preguntas</p>
      <h2>Lo que suele preguntarse antes de contratar.</h2>
    </div>
    <div class="faq">
      <details><summary>¿Cómo sé que un maestro está verificado?</summary><p>Su perfil muestra el nivel de verificación y la fecha. El nivel 3 significa identidad, domicilio y dos referencias revisadas. Si no tiene sello, sigue en proceso: puedes contactarlo, pero te lo decimos claro.</p></details>
      <details><summary>¿TallerAbierto cobra comisión?</summary><p>No. Buscar y contactar es gratis para el cliente. El maestro paga solo si decide usar las herramientas de cobro o visibilidad premium, más adelante.</p></details>
      <details><summary>¿Qué pasa si el trabajo sale mal?</summary><p>Documentamos la solicitud y acompañamos la mediación. No somos árbitros ni aseguradora: antes de contratar, pide alcance y garantía por escrito. En <a href="/confianza">/confianza</a> explicamos hasta dónde llega nuestro acompañamiento.</p></details>
      <details><summary>¿Los perfiles de ejemplo son reales?</summary><p>Los perfiles marcados como “ejemplo” son ilustrativos y no tienen teléfono real. Los talleres reales se publican después de la verificación y se marcan como verificados.</p></details>
    </div>
  </div>
</section>

<section class="cta">
  <div class="wrap">
    <div>
      <h2>¿Tienes un oficio? Aquí está tu cliente.</h2>
      <p>Publica tu perfil gratis. Te verificamos a mano y te damos panel para atender solicitudes y reseñas.</p>
    </div>
    <div style="display:flex;gap:10px;flex-wrap:wrap">
      <a class="btn solid big" href="/publicar">Publicar mi perfil</a>
      <a class="btn big" href="https://wa.me/?text=<?= rawurlencode('Encontré TallerAbierto.mx, el directorio de oficios de México. Maestros con verificación por niveles y contacto directo: https://tallerabierto.mx') ?>" target="_blank" rel="noopener">Compartir por WhatsApp</a>
      <a class="btn big" href="/apoya">Apoyar la campaña</a>
    </div>
  </div>
</section>

<?php if (!empty($mapaTalleres)): ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  if (typeof L === 'undefined') { return; }
  var puntos = <?= json_encode($mapaTalleres, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
  var mapa = L.map('mapa-home', { scrollWheelZoom: false, zoomControl: true }).setView([20.675, -103.36], 12);
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19,
    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
  }).addTo(mapa);
  var icono = L.divIcon({ className: 'pin-mapa', html: '<span></span>', iconSize: [16, 16], iconAnchor: [8, 8] });
  puntos.forEach(function (p) {
    var m = L.marker([parseFloat(p.lat), parseFloat(p.lng)], { icon: icono }).addTo(mapa);
    m.bindPopup('<b>' + p.nombre + '</b><br>' + p.oficio + ' · ' + p.colonia + '<br><a href="/taller/' + p.slug + '">Ver perfil</a>');
  });
});
</script>
<?php endif; ?>
