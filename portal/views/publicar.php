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
        <p class="desc">Publica tu perfil gratis desde cualquier ciudad de México. Confirmas tu correo, tu perfil se activa y después revisamos identidad y oficio para subir de nivel. Sin comisión por aparecer.</p>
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
        <div class="errores" role="alert">
          <strong>Revisa estos puntos:</strong>
          <ul><?php foreach ($errores as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul>
        </div>
      <?php endif; ?>
      <form class="form" method="post" action="/publicar" enctype="multipart/form-data">
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <h2>Publica tu perfil</h2>
        <p class="sub">Tarda 2 minutos. Confirmas tu correo y tu perfil se activa automáticamente.</p>

        <div class="campo">
          <label for="nombre">Nombre del taller o negocio</label>
          <input id="nombre" name="nombre" required minlength="3" maxlength="160" value="<?= e((string) ($datos['nombre'] ?? '')) ?>" placeholder="Herrería Ramírez">
        </div>
        <div class="campo">
          <label for="responsable">Tu nombre (la persona que responde)</label>
          <input id="responsable" name="responsable" autocomplete="name" required minlength="3" maxlength="120" value="<?= e((string) ($datos['responsable'] ?? '')) ?>" placeholder="Juan Ramírez">
          <span class="ayuda">Así aparecerá tu perfil: personas, no logos.</span>
        </div>
        <div class="campo">
          <label for="foto">Foto de portada o logo</label>
          <input id="foto" name="foto" type="file" accept="image/*" aria-describedby="foto-ayuda">
          <span class="ayuda" id="foto-ayuda">Toma una foto de tu trabajo o sube tu logo. JPG, PNG o WebP, máximo 8 MB. Se usa como portada de tu perfil.</span>
          <div class="foto-preview" id="foto-preview" hidden>
            <img id="foto-preview-img" alt="Vista previa de tu foto">
            <span id="foto-nombre"></span>
          </div>
        </div>
        <div class="campo">
          <label for="logo">Logo (opcional)</label>
          <input id="logo" name="logo" type="file" accept="image/png,image/webp,image/jpeg" aria-describedby="logo-ayuda">
          <span class="ayuda" id="logo-ayuda">Si tienes logo, súbelo en PNG con fondo transparente. Se muestra en tu ficha.</span>
        </div>
        <div class="campo">
          <label for="oficio_id">Oficio</label>
          <select id="oficio_id" name="oficio_id" required>
            <option value="">Elige tu oficio</option>
            <?php foreach (agrupar_oficios($oficios) as $clave => $grupo): ?>
              <optgroup label="<?= e(etiqueta_categoria($clave)) ?>">
                <?php foreach ($grupo as $oficio): ?>
                  <option value="<?= (int) $oficio['id'] ?>"<?= (int) ($datos['oficio_id'] ?? 0) === (int) $oficio['id'] ? ' selected' : '' ?>><?= e($oficio['nombre']) ?></option>
                <?php endforeach; ?>
              </optgroup>
            <?php endforeach; ?>
            <option value="nuevo"<?= ($datos['oficio_nuevo'] ?? '') !== '' ? ' selected' : '' ?>>Mi oficio no está en la lista</option>
          </select>
        </div>
        <div class="campo" id="campo-oficio-nuevo" style="display:none">
          <label for="oficio_nuevo">Nombre de tu oficio</label>
          <input id="oficio_nuevo" name="oficio_nuevo" maxlength="80" value="<?= e((string) ($datos['oficio_nuevo'] ?? '')) ?>" placeholder="Azulejero, yesero, lavado de autos…">
          <span class="ayuda">Si no está en la lista, lo revisamos y lo sumamos al catálogo.</span>
        </div>
        <div class="campo" id="campo-categoria-nueva" style="display:none">
          <label for="categoria_nueva">Familia del oficio</label>
          <select id="categoria_nueva" name="categoria_nueva">
            <?php foreach (categorias_oficio() as $clave => $meta): ?>
              <option value="<?= e($clave) ?>"<?= ($datos['categoria_nueva'] ?? 'tecnico') === $clave ? ' selected' : '' ?>><?= e($meta[0]) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="campo">
          <label for="colonia">Colonia</label>
          <input id="colonia" name="colonia" autocomplete="address-level3" required maxlength="120" value="<?= e((string) ($datos['colonia'] ?? '')) ?>" placeholder="Doctores">
          <span class="ayuda">La colonia donde trabajas o donde está tu taller.</span>
        </div>
        <div class="campo">
          <label for="municipio">Municipio</label>
          <input id="municipio" name="municipio" autocomplete="address-level2" required maxlength="120" value="<?= e((string) ($datos['municipio'] ?? '')) ?>" placeholder="Tu ciudad">
        </div>
        <div class="campo">
          <label for="whatsapp">WhatsApp (10 dígitos)</label>
          <input id="whatsapp" name="whatsapp" autocomplete="tel" required inputmode="tel" pattern="[0-9]{10,15}" maxlength="15" value="<?= e((string) ($datos['whatsapp'] ?? '')) ?>" placeholder="3312345678">
          <span class="ayuda">Solo se muestra a quien te pide contacto; no se publica abierto.</span>
        </div>
        <div class="campo">
          <label for="correo">Correo para activar tu perfil</label>
          <input id="correo" name="correo" type="email" autocomplete="email" maxlength="190" required value="<?= e((string) ($datos['correo'] ?? '')) ?>" placeholder="taller@ejemplo.mx">
          <span class="ayuda">Te enviamos un enlace. Al confirmarlo, tu perfil se publica automáticamente. No lo mostramos en tu ficha.</span>
        </div>
        <div class="campo">
          <label for="descripcion">¿Qué haces y cómo trabajas?</label>
          <textarea id="descripcion" name="descripcion" maxlength="1200" placeholder="Rejas, portones y protecciones a medida. Trabajo con perfil cuadrado, soldadura y acabado anticorrosivo."><?= e((string) ($datos['descripcion'] ?? '')) ?></textarea>
        </div>
        <noscript><p class="ayuda">Activa JavaScript para crear un oficio nuevo, o elige uno de la lista.</p></noscript>
        <div class="oculto" aria-hidden="true"><label>Sitio web<input type="text" name="sitio_web" tabindex="-1" autocomplete="off"></label></div>

        <button class="btn solid big" type="submit">Enviar mi perfil</button>
        <p style="font-size:11.5px;color:var(--suave);margin-top:12px">Al enviar aceptas que te contactemos para verificar tu perfil. Puedes pedir la baja de tus datos cuando quieras.</p>
        <script>
        (function(){
          var foto = document.getElementById('foto');
          var prev = document.getElementById('foto-preview');
          var img = document.getElementById('foto-preview-img');
          var nom = document.getElementById('foto-nombre');
          if (foto) {
            foto.addEventListener('change', function(){
              var f = foto.files && foto.files[0];
              if (!f) { prev.hidden = true; return; }
              if (!/^image\//.test(f.type)) { prev.hidden = true; return; }
              img.src = URL.createObjectURL(f);
              nom.textContent = f.name;
              prev.hidden = false;
            });
          }
          var sel = document.getElementById('oficio_id');
          var campo = document.getElementById('campo-oficio-nuevo');
          var cat = document.getElementById('campo-categoria-nueva');
          function sync(){
            var nuevo = sel.value === 'nuevo';
            campo.style.display = nuevo ? 'flex' : 'none';
            cat.style.display = nuevo ? 'flex' : 'none';
            document.getElementById('oficio_nuevo').required = nuevo;
          }
          sel.addEventListener('change', sync); sync();
        })();
        </script>
      </form>
    </div>
  </div>
</section>
