<?php
/** @var string $csrf */
?>
<section style="padding:clamp(50px,9vw,110px) 0;border-bottom:0">
  <div class="wrap" style="max-width:460px">
    <p class="kicker">Acceso interno</p>
    <h1 style="font-size:clamp(32px,5vw,44px);margin:10px 0 8px">Panel de TallerAbierto</h1>
    <p style="color:var(--suave);margin-bottom:22px">Solo para administración del directorio. Aquí se revisan y publican los talleres y se ven las solicitudes de contacto.</p>
    <form class="form" method="post" action="/admin/entrar">
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
      <div class="campo">
        <label for="password">Contraseña de administración</label>
        <input id="password" name="password" type="password" required autocomplete="current-password" autofocus>
      </div>
      <button class="btn solid" type="submit">Entrar al panel</button>
      <p style="font-size:11.5px;color:var(--suave);margin-top:12px">Si no tienes la contraseña, pídesela al responsable del proyecto. No hay recuperación por correo todavía.</p>
    </form>
  </div>
</section>
