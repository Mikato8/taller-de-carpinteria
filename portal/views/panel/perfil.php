<?php
/** @var array<string,mixed> $taller */
/** @var array<int,string> $errores */
$nivel = (int) ($taller['ver_nivel'] ?? 0);
$verif = nivel_verificacion($nivel);
$esDemo = !empty($taller['es_demo']);
$correoOk = !empty($taller['correo_verificado_en']);
?>
<div class="panel-cabecera">
  <div>
    <p class="kicker">Mi perfil</p>
    <h1>Lo que ve el cliente.</h1>
    <p>Mantén tus datos al día. La verificación se revisa a mano y no se edita desde aquí.</p>
  </div>
  <a class="btn" href="/taller/<?= e($taller['slug']) ?>" target="_blank" rel="noopener">Ver perfil público</a>
</div>

<?php if ($errores !== []): ?>
  <div class="flash error"><ul><?php foreach ($errores as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<div class="panel-grid">
  <form class="p-card form" method="post" action="/panel/perfil" enctype="multipart/form-data">
    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
    <h2 style="margin-top:0">Datos públicos</h2>
    <div class="campo">
      <label for="responsable">Nombre de la persona</label>
      <input id="responsable" name="responsable" value="<?= e((string) ($taller['responsable'] ?? '')) ?>" required maxlength="120">
    </div>
    <div class="campo">
      <label for="descripcion">Descripción de tu oficio</label>
      <textarea id="descripcion" name="descripcion" maxlength="1200" placeholder="Qué haces, cómo trabajas, qué incluye…"><?= e((string) $taller['descripcion']) ?></textarea>
    </div>
    <div class="campo">
      <label for="foto">Cambiar foto de portada</label>
      <input id="foto" name="foto" type="file" accept="image/*">
      <span class="ayuda">JPG, PNG o WebP, máximo 8 MB. Reemplaza la foto actual.</span>
    </div>
    <div class="campo">
      <label for="logo">Cambiar logo (opcional)</label>
      <input id="logo" name="logo" type="file" accept="image/png,image/webp,image/jpeg">
      <span class="ayuda">PNG con fondo transparente. Se muestra en tu ficha pública.</span>
    </div>
    <div class="campo">
      <label for="whatsapp">WhatsApp</label>
      <input id="whatsapp" name="whatsapp" value="<?= e((string) ($taller['whatsapp'] ?? '')) ?>" inputmode="tel" maxlength="15" placeholder="3312345678">
    </div>
    <div class="p-dos">
      <div class="campo">
        <label for="colonia">Colonia</label>
        <input id="colonia" name="colonia" value="<?= e((string) $taller['colonia']) ?>" required maxlength="120">
      </div>
      <div class="campo">
        <label for="municipio">Municipio</label>
        <input id="municipio" name="municipio" value="<?= e((string) $taller['municipio']) ?>" required maxlength="120">
      </div>
    </div>
    <div class="campo">
      <label for="horario">Horario</label>
      <input id="horario" name="horario" value="<?= e((string) ($taller['horario'] ?? '')) ?>" maxlength="180" placeholder="Lun a sáb · 9:00–18:00">
    </div>
    <div class="campo">
      <label for="precio">Precio desde (MXN)</label>
      <input id="precio" name="precio" type="number" min="0" step="50" value="<?= $taller['precio_desde_centavos'] ? (int) round(((int) $taller['precio_desde_centavos']) / 100) : '' ?>" placeholder="1800">
    </div>
    <button class="btn solid" type="submit">Guardar cambios</button>
  </form>

  <aside>
    <section class="p-card">
      <div class="p-card-head"><h2>Verificación</h2></div>
      <?php if ($esDemo): ?>
        <p class="p-verif-titulo">Perfil de ejemplo</p>
        <p class="p-verif-texto">Este perfil muestra el formato, pero no está verificado ni tiene teléfono real. Cuando sea un maestro real, aquí verás su nivel y fecha de revisión.</p>
      <?php else: ?>
        <p class="p-verif-titulo"><?= $correoOk ? 'Correo verificado' : 'Correo pendiente' ?></p>
        <p class="p-verif-texto"><?= $correoOk ? 'Tu correo está confirmado. La verificación de identidad se revisa a mano.' : 'Confirma tu correo para activar tu perfil: ' . e((string) $taller['correo']) ?></p>
        <ul class="p-check">
          <li class="<?= $nivel >= 1 ? 'ok' : '' ?>">Identidad y teléfono</li>
          <li class="<?= $nivel >= 2 ? 'ok' : '' ?>">Domicilio</li>
          <li class="<?= $nivel >= 3 ? 'ok' : '' ?>">Dos referencias</li>
        </ul>
        <?php if ($nivel < 3): ?>
          <p class="p-ayuda">Para subir de nivel, escríbenos con tu INE, comprobante de domicilio y dos referencias. No se publican.</p>
        <?php endif; ?>
      <?php endif; ?>
      <a class="btn" href="mailto:informes@tallerabierto.mx?subject=Verificaci%C3%B3n%20de%20mi%20perfil">Enviar documentos</a>
    </section>

    <section class="p-card" style="margin-top:14px">
      <div class="p-card-head"><h2>Foto y galería</h2></div>
      <p class="p-ayuda">La foto de portada y las fotos de trabajos se cargan manualmente durante la verificación. Escríbenos para actualizarlas.</p>
      <?php if (!empty($taller['foto'])): ?><img style="width:100%;border:1.5px solid var(--linea);margin-top:10px" src="<?= e(foto_url($taller['foto']) ?? '') ?>" alt="Foto actual de <?= e($taller['nombre']) ?>"><?php endif; ?>
      <?php if (!empty($taller['logo'])): ?><p class="p-ayuda" style="margin-top:12px">Logo actual:</p><img style="max-width:140px;max-height:140px;border:1px solid var(--linea);background:var(--papel);padding:6px" src="<?= e(foto_url($taller['logo']) ?? '') ?>" alt="Logo actual de <?= e($taller['nombre']) ?>"><?php endif; ?>
    </section>
  </aside>
</div>
