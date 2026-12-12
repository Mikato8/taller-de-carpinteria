<?php ?>
<section class="pagina" style="min-height:70vh;display:flex;align-items:center">
  <div class="wrap" style="max-width:520px">
    <p class="kicker">Panel del maestro</p>
    <h1 style="font-size:clamp(32px,4.6vw,46px);margin:8px 0 10px">Tu oficio, <em>en orden</em>.</h1>
    <p style="color:var(--suave);margin-bottom:22px">Entra con el correo que registraste en tu perfil. Te enviamos un enlace de un solo uso; no hay contraseña que recordar.</p>
    <form class="form" method="post" action="/panel/entrar">
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
      <div class="campo">
        <label for="correo">Correo de tu perfil</label>
        <input id="correo" name="correo" type="email" required autocomplete="email" placeholder="tu@correo.com" autofocus>
      </div>
      <button class="btn solid" type="submit">Enviarme el enlace</button>
      <p style="font-size:11.5px;color:var(--suave);margin-top:12px">El enlace vence en 30 minutos y solo se usa una vez. Si no tienes correo registrado, <a href="/publicar">publica tu perfil</a> o escríbenos.</p>
    </form>
  </div>
</section>
