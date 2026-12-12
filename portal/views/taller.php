<?php
/** @var array<string,mixed> $taller */
/** @var array<int,array<string,mixed>> $servicios */
/** @var array<int,array<string,mixed>> $resenas */
/** @var string $csrf */
$nombrePersona = trim((string) ($taller['responsable'] ?? '')) !== '' ? $taller['responsable'] : $taller['nombre'];
$foto = foto_url($taller['foto'] ?? null);
$nivel = (int) ($taller['ver_nivel'] ?? 0);
$esDemo = !empty($taller['es_demo']);
$verif = nivel_verificacion($nivel);
$galeria = json_decode((string) ($taller['galeria'] ?? '[]'), true);
$galeria = is_array($galeria) ? array_values(array_filter(array_map('foto_url', $galeria))) : [];
?>
<section class="ficha-page">
  <div class="wrap">
    <p class="miga"><a href="/">Inicio</a> / <a href="/oficios/<?= e($taller['oficio_slug']) ?>"><?= e($taller['oficio']) ?></a> / <?= e($nombrePersona) ?></p>

    <?php if ($taller['es_demo']): ?>
      <div class="demo-banner">
        <b>Perfil de ejemplo.</b> Estamos verificando a los primeros maestros; cobertura inicial en Guadalajara. Este perfil muestra cómo se verá uno real; todavía no tiene teléfono ni reseñas de clientes.
      </div>
    <?php endif; ?>

    <div class="perfil-cover">
      <?php if ($foto): ?>
        <img src="<?= e($foto) ?>" alt="<?= e($taller['oficio']) ?>: <?= e($taller['nombre']) ?>" width="1200" height="500">
      <?php else: ?>
        <div class="vacio"><?= e(iniciales((string) $nombrePersona)) ?></div>
      <?php endif; ?>
    </div>

    <div class="perfil-head">
      <div>
        <div class="identidad">
          <span class="avatar grande" aria-hidden="true"><?= e(iniciales((string) $nombrePersona)) ?></span>
          <div style="padding-top:46px">
            <h1><?= e($nombrePersona) ?></h1>
            <p class="rol"><?= e($taller['oficio']) ?> · <?= e($taller['nombre']) ?></p>
            <p class="lugar"><?= e($taller['colonia']) ?>, <?= e($taller['municipio']) ?>, <?= e($taller['estado_geo']) ?></p>
          </div>
          <?php if (!empty($taller['logo'])): ?>
            <div class="logo-taller"><img src="<?= e(foto_url($taller['logo']) ?? '') ?>" alt="Logo de <?= e($taller['nombre']) ?>"></div>
          <?php endif; ?>
        </div>

        <div style="display:flex;flex-wrap:wrap;gap:8px;margin-top:14px">
          <?php if ($esDemo): ?>
            <span class="badge-suave">Perfil de ejemplo</span>
          <?php else: ?>
            <?php if ($nivel > 0): ?><span class="badge-verif"><?= e($verif['etiqueta']) ?></span><?php endif; ?>
            <?php if (!empty($taller['verificado_en'])): ?><span class="badge-suave">Verificado desde <?= e(fecha_mes($taller['verificado_en'])) ?></span><?php endif; ?>
          <?php endif; ?>
          <?php if (!$esDemo && !empty($taller['correo_verificado_en'])): ?><span class="badge-suave">Correo verificado</span><?php endif; ?>
          <?php if (!empty($taller['respuesta_min'])): ?><span class="badge-suave">Responde <?= e(minutos_legibles((int) $taller['respuesta_min'])) ?></span><?php endif; ?>
          <?php if (!empty($taller['miembro_desde'])): ?><span class="badge-suave">En TallerAbierto desde <?= e(fecha_mes($taller['miembro_desde'])) ?></span><?php endif; ?>
        </div>

        <p class="desc"><?= e($taller['descripcion']) ?></p>

        <div class="stats-perfil">
          <?php if (!empty($taller['anos_experiencia'])): ?><div><b><?= (int) $taller['anos_experiencia'] ?></b><span>años de oficio</span></div><?php endif; ?>
          <?php if (!empty($taller['trabajos'])): ?><div><b><?= (int) $taller['trabajos'] ?></b><span>trabajos realizados</span></div><?php endif; ?>
          <div><b><?= number_format((float) $taller['rating'], 1) ?></b><span><?= (int) $taller['resenas_count'] ?> reseñas</span></div>
          <div><b><?= e(minutos_legibles($taller['respuesta_min'] !== null ? (int) $taller['respuesta_min'] : null)) ?></b><span>tiempo de respuesta</span></div>
        </div>

        <?php if ($galeria !== []): ?>
          <div class="galeria">
            <?php foreach (array_slice($galeria, 0, 3) as $g): ?>
              <img src="<?= e($g) ?>" alt="Trabajo de <?= e($taller['nombre']) ?>" loading="lazy" width="600" height="450">
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>

      <aside class="lateral perfil">
        <p class="precio-label">Precio desde</p>
        <p class="precio"><?= e(precio($taller['precio_desde_centavos'] !== null ? (int) $taller['precio_desde_centavos'] : null)) ?></p>
        <?php if (!empty($taller['precio_nota'])): ?><p style="font-size:12.5px;color:var(--suave);margin-bottom:8px"><?= e($taller['precio_nota']) ?></p><?php endif; ?>
        <?php if (!empty($taller['whatsapp'])): ?>
          <a class="btn wa" href="https://wa.me/52<?= e($taller['whatsapp']) ?>?text=<?= rawurlencode('Hola, vi tu perfil en TallerAbierto y quiero cotizar.') ?>" rel="noopener" target="_blank">Escribir por WhatsApp</a>
        <?php else: ?>
          <a class="btn solid" href="#contacto">Pedir contacto</a>
        <?php endif; ?>
        <div class="fila"><span>Zona</span><b><?= e($taller['colonia']) ?>, <?= e($taller['municipio']) ?></b></div>
        <?php if (!empty($taller['horario'])): ?><div class="fila"><span>Horario</span><b><?= e($taller['horario']) ?></b></div><?php endif; ?>
        <div class="fila"><span>Verificación</span><b><?= $esDemo ? 'Ejemplo' : ($nivel > 0 ? 'Nivel ' . $nivel . ' de 3' : 'En proceso') ?></b></div>
        <div class="fila"><span>Reseñas</span><b><?= (int) $taller['resenas_count'] ?> <?= $esDemo ? 'de ejemplo' : 'con trabajo' ?></b></div>
        <p class="aviso"><?php if ($taller['es_demo']): ?>Perfil de ejemplo: sin teléfono real todavía.<?php else: ?>Tus datos solo se comparten con este maestro para responder tu solicitud.<?php endif; ?></p>
      </aside>
    </div>

    <div class="ficha-grid">
      <div>
        <div class="trust-box <?= $esDemo ? 'ejemplo' : '' ?>">
          <?php if ($esDemo): ?>
            <h3>Perfil de ejemplo</h3>
            <p>Así se verá un perfil real cuando complete la verificación. Este ejemplo no tiene teléfono ni reseñas de clientes; sirve para mostrar el formato, no para contratar.</p>
          <?php else: ?>
            <h3><?= e($verif['etiqueta']) ?></h3>
            <p><?= e($verif['detalle']) ?></p>
            <ul>
              <li class="<?= $nivel >= 1 ? '' : 'pend' ?>">Identidad y teléfono revisados</li>
              <li class="<?= $nivel >= 2 ? '' : 'pend' ?>">Domicilio en la colonia que publica</li>
              <li class="<?= $nivel >= 3 ? '' : 'pend' ?>">Dos referencias de clientes</li>
            </ul>
            <?php if (!empty($taller['verificado_en'])): ?><span class="fecha">Última revisión: <?= e(fecha_mes($taller['verificado_en'])) ?></span><?php endif; ?>
          <?php endif; ?>
          <p style="margin-top:8px"><a href="/confianza">Cómo verificamos y qué no hacemos</a></p>
        </div>

        <?php if ($servicios !== []): ?>
          <h2 style="margin-top:30px">Servicios y precios</h2>
          <ul class="lista-serv">
            <?php foreach ($servicios as $servicio): ?>
              <li><span><?= e($servicio['nombre']) ?></span><b><?= e(precio($servicio['precio_desde_centavos'] !== null ? (int) $servicio['precio_desde_centavos'] : null)) ?><?= $servicio['unidad'] ? ' / ' . e($servicio['unidad']) : '' ?></b></li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>

        <h2 style="margin-top:36px">Lo que dicen los clientes</h2>
        <?php if ($resenas === []): ?>
          <p class="nota">Todavía no hay reseñas. La primera se publica después de un trabajo confirmado.</p>
        <?php else: ?>
          <?php foreach ($resenas as $resena): ?>
            <div class="resena">
              <span class="avatar" aria-hidden="true"><?= e(iniciales((string) $resena['autor_nombre'])) ?></span>
              <div>
                <div class="quien"><?= e($resena['autor_nombre']) ?><span class="stars"><?= estrellas((float) $resena['calificacion']) ?></span></div>
                <?php if (!empty($resena['trabajo'])): ?><div class="trabajo"><?= e($resena['trabajo']) ?></div><?php endif; ?>
                <p><?= e($resena['texto']) ?></p>
                <?php if (!empty($resena['respuesta'])): ?><div class="respuesta"><b>Respuesta del maestro:</b> <?= e($resena['respuesta']) ?></div><?php endif; ?>
                <div class="fecha"><?= e(fecha_mes($resena['creado_en'])) ?><?= !empty($resena['verificada']) ? ' · reseña verificada' : ($taller['es_demo'] ? ' · reseña de ejemplo' : '') ?></div>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>

        <h2 style="margin-top:36px" id="contacto">Pedir contacto</h2>
        <form class="form" method="post" action="/taller/<?= e($taller['slug']) ?>/contacto">
          <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
          <p class="sub">Déjanos tu nombre y teléfono. Le pasamos la solicitud al maestro y te contacta. Sin costo y sin registro.</p>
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
      </div>

      <aside>
        <h2 style="font-size:20px">Cómo contratar</h2>
        <div class="pasos3" style="grid-template-columns:1fr;border:1.5px solid var(--linea)">
          <div class="paso" style="border-right:0"><span class="n">01</span><h3 style="font-size:18px">Pide contacto</h3><p>Te escribe el maestro por WhatsApp o teléfono.</p></div>
          <div class="paso" style="border-right:0"><span class="n">02</span><h3 style="font-size:18px">Acuerda por escrito</h3><p>Alcance, anticipo y fecha. Pide garantía por escrito.</p></div>
          <div class="paso" style="border-right:0"><span class="n">03</span><h3 style="font-size:18px">Deja reseña</h3><p>Solo después del trabajo. Así crece la confianza.</p></div>
        </div>
        <div class="trust-box" style="background:var(--blanco);border-color:var(--linea)">
          <h3 style="font-size:17px">Antes de pagar</h3>
          <ul>
            <li>Pide identificación y domicilio.</li>
            <li>Acuerda anticipo máximo del 50%.</li>
            <li>Exige garantía y fecha por escrito.</li>
            <li>No pagues la totalidad antes de ver el trabajo.</li>
          </ul>
        </div>
      </aside>
    </div>
  </div>
</section>
