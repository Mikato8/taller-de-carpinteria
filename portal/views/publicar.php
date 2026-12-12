<?php
/** @var array<int,array<string,mixed>> $oficios */
/** @var array<string,mixed> $datos */
/** @var array<int,string> $errores */
/** @var string $csrf */
?>
<section class="ficha-page">
  <div class="wrap">
    <p class="miga"><a href="/">Inicio</a> / Publica tu taller</p>
    <div class="ficha-hero" style="border-bottom:0">
      <div>
        <p class="kicker">Para quien vive de su oficio</p>
        <h1>Si sabes hacerlo,<br><em>aquí está tu cliente.</em></h1>
        <p class="desc">Publica tu taller gratis. Te verificamos a mano (identidad y oficio) y te damos una ficha con precio desde, servicios y contacto. Sin comisión por aparecer.</p>
        <div class="chips">
          <span>Gratis</span><a href="#form">Verificación a mano</a><a href="#form">Sin comisión</a>
        </div>
      </div>
      <aside class="lateral">
        <p class="precio-label">Lo que recibes</p>
        <p class="precio" style="font-size:24px;line-height:1.25">Una ficha que se puede comparar</p>
        <div class="meta">
          <span>· Perfil público con tu oficio y colonia</span>
          <span>· Solicitudes de contacto con nombre y teléfono</span>
          <span>· Sello de verificado cuando completes la revisión</span>
          <span>· Herramientas de cotización en la siguiente fase</span>
        </div>
      </aside>
    </div>

    <div id="form" style="padding-top:20px">
      <?php if ($errores !== []): ?>
        <div class="errores">
          <strong>Revisa estos puntos:</strong>
          <ul><?php foreach ($errores as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul>
        </div>
      <?php endif; ?>
      <form class="form" method="post" action="/publicar">
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <h2>Publica tu taller</h2>
        <p class="sub">Tarda 2 minutos. Revisamos cada alta antes de publicarla.</p>

        <div class="campo">
          <label for="nombre">Nombre del taller o negocio</label>
          <input id="nombre" name="nombre" required minlength="3" maxlength="160" value="<?= e((string) ($datos['nombre'] ?? '')) ?>" placeholder="Herrería Ramírez">
        </div>
        <div class="campo">
          <label for="responsable">Tu nombre (la persona que responde)</label>
          <input id="responsable" name="responsable" required minlength="3" maxlength="120" value="<?= e((string) ($datos['responsable'] ?? '')) ?>" placeholder="Juan Ramírez">
          <span class="ayuda">Así aparecerá tu perfil: personas, no logos.</span>
        </div>
        <div class="campo">
          <label for="oficio_id">Oficio</label>
          <select id="oficio_id" name="oficio_id" required>
            <option value="">Elige tu oficio</option>
            <?php foreach ($oficios as $oficio): ?>
              <option value="<?= (int) $oficio['id'] ?>"<?= (int) ($datos['oficio_id'] ?? 0) === (int) $oficio['id'] ? ' selected' : '' ?>><?= e($oficio['nombre']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="campo">
          <label for="colonia">Colonia</label>
          <input id="colonia" name="colonia" required maxlength="120" value="<?= e((string) ($datos['colonia'] ?? '')) ?>" placeholder="Doctores">
          <span class="ayuda">La colonia donde trabajas o donde está tu taller.</span>
        </div>
        <div class="campo">
          <label for="municipio">Municipio</label>
          <input id="municipio" name="municipio" maxlength="120" value="<?= e((string) ($datos['municipio'] ?? 'Guadalajara')) ?>">
        </div>
        <div class="campo">
          <label for="whatsapp">WhatsApp (10 dígitos)</label>
          <input id="whatsapp" name="whatsapp" required inputmode="tel" pattern="[0-9]{10,15}" maxlength="15" value="<?= e((string) ($datos['whatsapp'] ?? '')) ?>" placeholder="3312345678">
          <span class="ayuda">Solo se muestra a quien te pide contacto; no se publica abierto.</span>
        </div>
        <div class="campo">
          <label for="correo">Correo (opcional)</label>
          <input id="correo" name="correo" type="email" maxlength="190" value="<?= e((string) ($datos['correo'] ?? '')) ?>" placeholder="taller@ejemplo.mx">
        </div>
        <div class="campo">
          <label for="descripcion">¿Qué haces y cómo trabajas?</label>
          <textarea id="descripcion" name="descripcion" maxlength="1200" placeholder="Rejas, portones y protecciones a medida. Trabajo con perfil cuadrado, soldadura y acabado anticorrosivo."><?= e((string) ($datos['descripcion'] ?? '')) ?></textarea>
        </div>
        <div class="oculto" aria-hidden="true"><label>Sitio web<input type="text" name="sitio_web" tabindex="-1" autocomplete="off"></label></div>

        <button class="btn solid big" type="submit">Enviar mi taller</button>
        <p style="font-size:11.5px;color:var(--suave);margin-top:12px">Al enviar aceptas que te contactemos para verificar tu taller. Puedes pedir la baja de tus datos cuando quieras.</p>
      </form>
    </div>
  </div>
</section>
