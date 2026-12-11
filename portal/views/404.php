<?php
/** @var string $titulo */
$mensaje = $mensaje ?? 'La página que buscas no existe o cambió de lugar.';
?>
<section style="padding:clamp(60px,9vw,120px) 0;text-align:center;border-bottom:0">
  <div class="wrap">
    <p class="kicker">Error</p>
    <h1 style="font-size:clamp(40px,6vw,68px);margin:12px 0 10px">Se perdió el oficio.</h1>
    <p style="color:var(--suave);margin:0 auto 26px;max-width:46ch"><?= e($mensaje) ?></p>
    <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap">
      <a class="btn solid" href="/buscar">Buscar talleres</a>
      <a class="btn" href="/">Ir al inicio</a>
    </div>
  </div>
</section>
