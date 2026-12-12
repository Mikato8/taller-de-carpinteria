<?php
/** @var string $error */
?>
<section class="pagina" style="min-height:60vh;display:flex;align-items:center">
  <div class="wrap" style="max-width:600px;text-align:center">
    <p class="kicker">Verificación</p>
    <h1 style="font-size:clamp(30px,4.6vw,44px);margin:10px 0 12px">El enlace no sirve.</h1>
    <p style="color:var(--suave);margin-bottom:22px"><?= e($error) ?></p>
    <div style="display:flex;gap:10px;justify-content:center;flex-wrap:wrap">
      <a class="btn solid" href="/panel/entrar">Entrar a mi panel</a>
      <a class="btn" href="/publicar">Volver a publicar</a>
    </div>
  </div>
</section>
