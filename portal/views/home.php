<?php
/** @var array<int,array<string,mixed>> $oficios */
/** @var array<int,array<string,mixed>> $destacados */
/** @var array<int,array<string,mixed>> $colonias */
/** @var int $total */
$oficioActual = '';
?>
<section class="hero">
  <div class="wrap hero-grid">
    <div>
      <p class="kicker">Directorio y comunidad de oficios · México</p>
      <h1>El oficio que buscas,<br><em>en la colonia donde vives.</em></h1>
      <p class="lead">Herreros, carpinteros, electricistas y panaderos con identidad revisada, precio desde y trabajos con foto. Encuentra a quien lo sabe hacer.</p>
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
          <a href="/buscar?oficio=<?= e($oficio['slug']) ?>"><?= e($oficio['nombre']) ?></a>
        <?php endforeach; ?>
      </div>
      <div class="trustline">
        <span class="stamp-mini">Oficio<br>revisado</span>
        <span><b><?= (int) $total ?> talleres publicados</b> · Guadalajara y zona metropolitana · contacto directo</span>
      </div>
    </div>
    <aside class="mapa" aria-label="Mapa de talleres">
      <svg viewBox="0 0 420 440" role="img" aria-label="Mapa ilustrado de Guadalajara">
        <rect width="420" height="440" fill="#E9DCC7"/>
        <g stroke="#D2C0A4" stroke-width="1">
          <path d="M0 60h420M0 132h420M0 214h420M0 296h420M0 372h420"/>
          <path d="M64 0v440M146 0v440M238 0v440M326 0v440"/>
        </g>
        <g fill="#E1D2BA">
          <rect x="8" y="8" width="48" height="44"/><rect x="72" y="8" width="66" height="44"/><rect x="154" y="8" width="76" height="44"/>
          <rect x="246" y="8" width="72" height="44"/><rect x="334" y="8" width="78" height="44"/>
          <rect x="8" y="68" width="48" height="56"/><rect x="72" y="68" width="66" height="56"/><rect x="154" y="68" width="76" height="56"/>
          <rect x="8" y="140" width="48" height="66"/><rect x="72" y="140" width="66" height="66"/><rect x="334" y="140" width="78" height="66"/>
          <rect x="8" y="222" width="48" height="66"/><rect x="154" y="222" width="76" height="66"/><rect x="246" y="222" width="72" height="66"/>
          <rect x="72" y="304" width="66" height="60"/><rect x="246" y="304" width="72" height="60"/><rect x="334" y="304" width="78" height="60"/>
          <rect x="8" y="380" width="48" height="52"/><rect x="72" y="380" width="66" height="52"/><rect x="154" y="380" width="76" height="52"/>
          <rect x="246" y="380" width="72" height="52"/><rect x="334" y="380" width="78" height="52"/>
        </g>
        <g fill="#CDBBA0"><rect x="154" y="140" width="76" height="66"/><rect x="246" y="140" width="72" height="66"/><rect x="154" y="304" width="76" height="60"/></g>
        <path d="M0 258c62-18 96 14 150 2s86-30 140-16 88 20 130 6" fill="none" stroke="#9DB4A6" stroke-width="7" opacity=".55"/>
        <g fill="#B2451E"><circle cx="120" cy="102" r="5"/><circle cx="292" cy="180" r="5"/><circle cx="176" cy="330" r="5"/></g>
        <path d="M120 102C170 120 220 150 292 180M292 180C280 240 220 300 176 330" fill="none" stroke="#B2451E" stroke-width="1" stroke-dasharray="3 4" opacity=".6"/>
      </svg>
      <div class="pin pin-1"><span>Herrería Ramírez</span><small>Doctores · 4.9 ★</small></div>
      <div class="pin pin-2"><span>Panadería La Espiga</span><small>Roma · 4.8 ★</small></div>
      <div class="pin pin-3"><span>Carpintería Soto</span><small>Analco · 5.0 ★</small></div>
      <div class="label">Guadalajara · talleres cerca de ti</div>
    </aside>
  </div>
</section>

<section id="oficios">
  <div class="wrap">
    <div class="sec-head">
      <p class="kicker">01 · Los oficios</p>
      <h2>Un índice de lo que se hace con las manos.</h2>
      <p class="sec-sub">Cada oficio tiene su directorio. Los que faltan los pide la comunidad y se agregan cuando podemos verificarlos.</p>
    </div>
    <div class="oficios-grid">
      <?php foreach ($oficios as $i => $oficio): ?>
        <a class="oficio" href="/buscar?oficio=<?= e($oficio['slug']) ?>">
          <span class="n"><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
          <h3><?= e($oficio['nombre']) ?></h3>
          <p><?= e($oficio['descripcion']) ?></p>
          <span class="count"><?= (int) $oficio['talleres'] ?> talleres</span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section>
  <div class="wrap">
    <div class="sec-head">
      <p class="kicker">02 · Talleres</p>
      <h2>Fichas que se pueden comparar.</h2>
      <p class="sec-sub">Precio desde, colonia, horario y trabajos con evidencia. El sello se revisa a mano.</p>
    </div>
    <div class="cards">
      <?php foreach ($destacados as $taller): ?>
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
    <p class="nota">Los perfiles con etiqueta de demostración son ilustrativos; los talleres reales se publican al verificarse.</p>
  </div>
</section>

<section>
  <div class="wrap">
    <div class="sec-head">
      <p class="kicker">03 · Cómo funciona</p>
      <h2>Sin intermediarios raros.</h2>
    </div>
    <div class="pasos3">
      <div class="paso"><span class="n">01</span><h3>Busca por oficio</h3><p>Filtra por oficio y colonia. Compara precio desde, reseñas y verificación.</p></div>
      <div class="paso"><span class="n">02</span><h3>Pide contacto</h3><p>Déjanos tu teléfono y el taller te contacta. Sin registro para mirar.</p></div>
      <div class="paso"><span class="n">03</span><h3>Confirma el trabajo</h3><p>Acuerda alcance, anticipo y garantía. Si algo falla, aquí queda la evidencia.</p></div>
    </div>
  </div>
</section>

<section class="cta">
  <div class="wrap">
    <div>
      <h2>¿Tienes un oficio? Aquí está tu cliente.</h2>
      <p>Publica tu taller gratis. Te verificamos a mano y te damos herramientas para cotizar y cobrar mejor.</p>
    </div>
    <a class="btn solid big" href="/publicar">Publicar mi taller</a>
  </div>
</section>
