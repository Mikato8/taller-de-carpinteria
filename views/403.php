<?php /** @var array{id:int,nombre:string}|null $usuario */ ?>
<!doctype html>
<html lang="es-MX"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Acceso restringido — TallerAbierto</title><link rel="stylesheet" href="/assets/estilos.css?v=<?= e((string) config('version')) ?>"></head>
<body><main class="contenedor" style="padding:80px 20px;max-width:620px;margin:auto">
<p class="eyebrow">Acceso restringido</p><h1 style="font-family:var(--serif);font-size:2.4rem">Solo el administrador</h1>
<p>La configuración de proveedores de IA está reservada para la cuenta del dueño de TallerAbierto.</p>
<p><a class="boton" href="/razonar">Volver a razonar</a></p></main></body></html>
