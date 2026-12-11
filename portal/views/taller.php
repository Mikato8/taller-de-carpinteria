<?php
/** @var array<string,mixed> $taller */
/** @var array<int,array<string,mixed>> $servicios */
/** @var array<int,array<string,mixed>> $resenas */
/** @var string $csrf */
?>
<section class="ficha-page">
  <div class="wrap">
    <p class="miga"><a href="/">Inicio</a> / <a href="/buscar?oficio=<?= e($taller['oficio_slug']) ?>"><?= e($taller['oficio']) ?></a> / <?= e($taller['nombre']) ?></p>

    <div class="ficha-hero">
      <div>
        <p class="kicker"><?= e($taller['oficio']) ?></p>
        <h1><?= e($taller['nombre']) ?>
          <?php if ($taller['es_demo']): ?><span class="badge-demo">Perfil demo</span><?php endif; ?>
        </h1>
        <p class="lugar"><?= e($taller['colonia']) ?>, <?= e($taller['municipio']) ?>, <?= e($taller['estado_geo']) ?><?= $taller['horario'] ? ' · ' . e($taller['horario']) : '' ?></p>
        <p class="desc"><?= e($taller['descripcion']) ?></p>
        <div class="rating" style="font-size:14px">
          <b style="font-size:28px"><?= number_format((float) $taller['rating'], 1) ?></b>
          <span><span class="stars" style="font-size:15px"><?= estrellas((float) $taller['rating']) ?></span><br><?= (int) $taller['resenas_count'] ?> reseñas<?= $taller['verificado'] ? ' · identidad y oficio revisados' : '' ?></span>
        </div>
      </div>

      <aside class="lateral">
        <p class="precio-label">Precio desde</p>
        <p class="precio"><?= e(precio($taller['precio_desde_centavos'] !== null ? (int) $taller['precio_desde_centavos'] : null)) ?></p>
        <?php if (!empty($taller['precio_nota'])): ?><p style="font-size:12.5px;color:var(--suave);margin-bottom:8px"><?= e($taller['precio_nota']) ?></p><?php endif; ?>
        <?php if (!empty($taller['whatsapp'])): ?>
          <a class="btn wa" href="https://wa.me/52<?= e($taller['whatsapp']) ?>?text=<?= rawurlencode('Hola, vi su taller en TallerAbierto y quiero cotizar.') ?>" rel="noopener" target="_blank">Escribir por WhatsApp</a>
        <?php else: ?>
          <a class="btn solid" href="#contacto">Pedir contacto</a>
        <?php endif; ?>
        <?php if (!$taller['es_demo'] && !empty($taller['telefono'])): ?><a class="btn" href="tel:<?= e($taller['telefono']) ?>">Llamar</a><?php endif; ?>
        <div class="meta">
          <span><b>Zona:</b> <?= e($taller['colonia']) ?>, <?= e($taller['municipio']) ?></span>
          <span><b>Estado:</b> <?= $taller['es_demo'] ? 'perfil de demostración' : ($taller['verificado'] ? 'verificado' : 'en verificación') ?></span>
        </div>
      </aside>
    </div>

    <div class="ficha-grid">
      <div>
        <?php if ($servicios !== []): ?>
          <h2>Servicios y precios</h2>
          <ul class="lista-serv">
            <?php foreach ($servicios as $servicio): ?>
              <li><span><?= e($servicio['nombre']) ?></span><b><?= e(precio($servicio['precio_desde_centavos'] !== null ? (int) $servicio['precio_desde_centavos'] : null)) ?><?= $servicio['unidad'] ? ' / ' . e($servicio['unidad']) : '' ?></b></li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>

        <h2 style="margin-top:30px" id="contacto">Pedir contacto</h2>
        <form class="form" method="post" action="/taller/<?= e($taller['slug']) ?>/contacto">
          <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
          <p class="sub">Déjanos tu nombre y teléfono. Le pasamos la solicitud al taller y te contactan. Sin costo y sin registro.</p>
          <div class="campo">
            <label for="nombre">Tu nombre</label>
            <input id="nombre" name="nombre" required minlength="3" maxlength="120" autocomplete="name">
          </div>
          <div class="campo">
            <label for="telefono">Tu teléfono (WhatsApp)</label>
            <input id="telefono" name="telefono" required inputmode="tel" pattern="[0-9+\s-]{10,15}" maxlength="15" autocomplete="tel" placeholder="33 1234 5678">
          </div>
          <div class="campo">
            <label for="mensaje">¿Qué necesitas? (opcional)</label>
            <textarea id="mensaje" name="mensaje" maxlength="2000" placeholder="Una reja de 2.4 m para casa, con instalación…"></textarea>
          </div>
          <div class="oculto" aria-hidden="true"><label>Sitio web<input type="text" name="sitio_web" tabindex="-1" autocomplete="off"></label></div>
          <button class="btn solid" type="submit">Enviar solicitud</button>
          <p style="font-size:11.5px;color:var(--suave);margin-top:12px">Al enviar aceptas que te contactemos para esta solicitud. No compartimos tus datos con terceros.</p>
        </form>

        <?php if ($resenas !== []): ?>
          <h2 style="margin-top:36px">Lo que dicen los clientes</h2>
          <?php foreach ($resenas as $resena): ?>
            <div class="resena">
              <div class="quien"><?= e($resena['autor_nombre']) ?><span><?= estrellas((float) $resena['calificacion']) ?></span></div>
              <p><?= e($resena['texto']) ?></p>
              <div class="fecha"><?= e(date('d/m/Y', strtotime((string) $resena['creado_en']))) ?></div>
            </div>
          <?php endforeach; ?>
          <p class="nota">Reseñas de demostración generadas para el MVP.</p>
        <?php endif; ?>
      </div>

      <aside>
        <h2 style="font-size:20px">Cómo contratar</h2>
        <div class="pasos3" style="grid-template-columns:1fr;border:1.5px solid var(--linea)">
          <div class="paso" style="border-right:0"><span class="n">01</span><h3 style="font-size:18px">Pide contacto</h3><p>Te llamamos o el taller te escribe por WhatsApp.</p></div>
          <div class="paso" style="border-right:0"><span class="n">02</span><h3 style="font-size:18px">Acuerda por escrito</h3><p>Alcance, anticipo y fecha. Pide garantía por escrito.</p></div>
          <div class="paso" style="border-right:0"><span class="n">03</span><h3 style="font-size:18px">Deja reseña</h3><p>Solo después del trabajo, con evidencia. Así crece la confianza.</p></div>
        </div>
        <?php if ($taller['es_demo']): ?>
          <p class="nota" style="margin-top:14px">Este perfil es de demostración: aún no tiene teléfono real. Si eres el taller, <a href="/publicar">publícalo</a> para verificarlo.</p>
        <?php endif; ?>
      </aside>
    </div>
  </div>
</section>
