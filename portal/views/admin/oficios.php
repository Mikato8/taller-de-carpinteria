<?php
/** @var array<int,array<string,mixed>> $oficios */
/** @var int $pendientes */
?>
<section>
  <div class="wrap">
    <p class="kicker">Catálogo</p>
    <h1 style="font-size:clamp(30px,4vw,44px);margin:8px 0 6px">Oficios y propuestas</h1>
    <p style="color:var(--suave);max-width:70ch">Los oficios que propone la comunidad llegan aquí como inactivos. Actívalos para que aparezcan en el catálogo público; al publicar un taller, su oficio se activa automáticamente.</p>
    <p style="margin:18px 0"><span class="pill <?= $pendientes > 0 ? 'pendiente' : 'publicado' ?>"><?= (int) $pendientes ?> por revisar</span></p>

    <table class="tabla">
      <thead>
        <tr>
          <th>Oficio</th>
          <th>Familia</th>
          <th>Talleres</th>
          <th>Estado</th>
          <th>Origen</th>
          <th>Acciones</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($oficios as $oficio): ?>
          <tr>
            <td>
              <a href="/oficios/<?= e($oficio['slug']) ?>" target="_blank" rel="noopener"><b><?= e($oficio['nombre']) ?></b></a>
              <br><span class="mini">/oficios/<?= e($oficio['slug']) ?></span>
            </td>
            <td><?= e(etiqueta_categoria((string) $oficio['categoria'])) ?></td>
            <td><?= (int) $oficio['talleres'] ?> publicados<br><span class="mini"><?= (int) $oficio['total_talleres'] ?> en total</span></td>
            <td>
              <span class="pill <?= $oficio['activo'] ? 'publicado' : 'pendiente' ?>"><?= $oficio['activo'] ? 'activo' : 'inactivo' ?></span>
            </td>
            <td><?= $oficio['propuesto'] ? '<span class="pill demo">propuesto</span>' : '<span class="mini">catálogo</span>' ?></td>
            <td class="acciones">
              <form method="post" action="/admin/oficios/<?= (int) $oficio['id'] ?>/estado">
                <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                <input type="hidden" name="activo" value="<?= $oficio['activo'] ? '0' : '1' ?>">
                <button class="btn-chico <?= $oficio['activo'] ? '' : 'ok' ?>" type="submit"><?= $oficio['activo'] ? 'Desactivar' : 'Activar' ?></button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
