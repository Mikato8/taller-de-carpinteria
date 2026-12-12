<?php
/** @var string $titulo */
/** @var bool $verifica */
$verifica = $verifica ?? false;
?>
<section style="padding:clamp(60px,9vw,120px) 0;text-align:center;border-bottom:0">
  <div class="wrap">
    <span class="stamp-mini" style="width:96px;height:96px;font-size:10px;margin:0 auto 20px"><?= $verifica ? 'Falta<br>un paso' : 'Gracias<br>de verdad' ?></span>
    <p class="kicker"><?= $verifica ? 'Activa tu perfil' : 'Recibido' ?></p>
    <h1 style="font-size:clamp(34px,5vw,56px);max-width:20ch;margin:12px auto 14px"><?= $verifica ? 'Revisa tu correo y activa tu perfil.' : 'Ya nos llegó. Te contactamos.' ?></h1>
    <?php if ($verifica): ?>
      <p style="color:var(--suave);margin:0 auto 10px;max-width:54ch">Te enviamos un enlace para confirmar tu correo. Al abrirlo, tu perfil se publica automáticamente y entras a tu panel.</p>
      <p style="color:var(--suave);margin:0 auto 26px;max-width:54ch;font-size:14px">Si no llega en unos minutos, revisa spam o escríbenos a <a href="mailto:informes@tallerabierto.mx">informes@tallerabierto.mx</a>.</p>
    <?php else: ?>
      <p style="color:var(--suave);margin:0 auto 26px;max-width:54ch">Revisamos cada solicitud a mano. Si es un taller, te escribimos por WhatsApp para verificar identidad y oficio. Si pediste contacto, el taller recibirá tus datos.</p>
    <?php endif; ?>
    <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap">
      <?php if ($verifica): ?>
        <a class="btn solid" href="/panel/entrar">Ya activé mi perfil</a>
        <a class="btn" href="/">Volver al inicio</a>
      <?php else: ?>
        <a class="btn solid" href="/buscar">Seguir buscando maestros</a>
        <a class="btn" href="/">Volver al inicio</a>
      <?php endif; ?>
    </div>
  </div>
</section>
