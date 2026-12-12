<?php
/** @var array<string,mixed> $taller */
/** @var array<int,array<string,mixed>> $resenas */
?>
<div class="panel-cabecera">
  <div>
    <p class="kicker">Reseñas</p>
    <h1>Lo que dicen de tu trabajo.</h1>
    <p>Responder una reseña, incluso las difíciles, mejora la confianza de quien está comparando.</p>
  </div>
</div>

<?php if ($resenas === []): ?>
  <div class="p-card"><p class="p-vacio">Aún no hay reseñas. Se publican después de un trabajo confirmado.</p></div>
<?php else: ?>
  <?php foreach ($resenas as $r): ?>
    <article class="p-card p-resena-card">
      <div class="p-resena-top">
        <div>
          <b><?= e($r['autor_nombre']) ?></b>
          <?php if (!empty($r['trabajo'])): ?><span class="p-trabajo"><?= e($r['trabajo']) ?></span><?php endif; ?>
        </div>
        <div style="text-align:right">
          <span class="stars"><?= estrellas((float) $r['calificacion']) ?></span>
          <small style="display:block"><?= e(fecha_mes($r['creado_en'])) ?></small>
        </div>
      </div>
      <p class="p-texto"><?= e($r['texto']) ?></p>
      <?php if (!empty($r['verificada'])): ?><span class="pill publicado">Verificada</span><?php elseif (!empty($taller['es_demo'])): ?><span class="pill demo">Ejemplo</span><?php endif; ?>
      <form method="post" action="/panel/resenas" class="p-respuesta-form">
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <input type="hidden" name="resena_id" value="<?= (int) $r['id'] ?>">
        <label for="resp-<?= (int) $r['id'] ?>">Tu respuesta pública</label>
        <textarea id="resp-<?= (int) $r['id'] ?>" name="respuesta" maxlength="1200" placeholder="Gracias por el comentario. Aquí está lo que hicimos…"><?= e((string) ($r['respuesta'] ?? '')) ?></textarea>
        <button class="btn solid" type="submit">Guardar respuesta</button>
      </form>
    </article>
  <?php endforeach; ?>
<?php endif; ?>
