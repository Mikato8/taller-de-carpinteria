<?php
/** @var array<int,array<string,mixed>> $talleres */
/** @var string $estado */
/** @var string $csrf */
$tabs = ['' => 'Todos', 'pendiente' => 'Pendientes', 'publicado' => 'Publicados', 'pausado' => 'Pausados', 'rechazado' => 'Rechazados'];
?>
<section style="padding:clamp(28px,4vw,48px) 0">
  <div class="wrap">
    <p class="kicker">Talleres</p>
    <h1 style="font-size:clamp(30px,4vw,42px);margin:8px 0 16px">Revisión y publicación</h1>
    <div class="tabs">
      <?php foreach ($tabs as $clave => $etiqueta): ?>
        <a href="/admin/talleres<?= $clave !== '' ? '?estado=' . urlencode($clave) : '' ?>"<?= ($estado === $clave || ($clave === '' && $estado === 'todos')) ? ' class="activo"' : '' ?>><?= e($etiqueta) ?></a>
      <?php endforeach; ?>
    </div>

    <?php if ($talleres === []): ?>
      <div class="vacio" style="padding:26px"><p>No hay talleres con ese estado.</p></div>
    <?php else: ?>
      <table class="tabla">
        <thead><tr><th>Taller</th><th>Oficio</th><th>Zona</th><th>Estado</th><th>Sello</th><th>Acciones</th></tr></thead>
        <tbody>
        <?php foreach ($talleres as $taller): ?>
          <tr>
            <td><b><a href="/taller/<?= e($taller['slug']) ?>" target="_blank" rel="noopener"><?= e($taller['nombre']) ?></a></b>
              <?php if ($taller['es_demo']): ?><span class="pill demo">demo</span><?php endif; ?>
              <br><span class="mini"><?= e(date('d/m/Y', strtotime((string) $taller['creado_en']))) ?></span></td>
            <td><?= e($taller['oficio']) ?></td>
            <td><?= e($taller['colonia']) ?>, <?= e($taller['municipio']) ?></td>
            <td><span class="pill <?= e($taller['estado']) ?>"><?= e($taller['estado']) ?></span></td>
            <td><?= $taller['verificado'] ? '✔ verificado' : '—' ?></td>
            <td class="acciones">
              <?php if ($taller['estado'] !== 'publicado'): ?>
                <form method="post" action="/admin/talleres/<?= (int) $taller['id'] ?>/estado">
                  <input type="hidden" name="csrf" value="<?= e($csrf) ?>"><input type="hidden" name="estado" value="publicado">
                  <button class="btn-chico ok" type="submit">Publicar</button>
                </form>
              <?php else: ?>
                <form method="post" action="/admin/talleres/<?= (int) $taller['id'] ?>/estado">
                  <input type="hidden" name="csrf" value="<?= e($csrf) ?>"><input type="hidden" name="estado" value="pausado">
                  <button class="btn-chico" type="submit">Pausar</button>
                </form>
              <?php endif; ?>
              <a class="btn-chico" href="/admin/taller/<?= (int) $taller['id'] ?>/panel">Panel</a>
              <form method="post" action="/admin/talleres/<?= (int) $taller['id'] ?>/verificado">
                <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                <button class="btn-chico" type="submit"><?= $taller['verificado'] ? 'Quitar sello' : 'Verificar' ?></button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</section>
