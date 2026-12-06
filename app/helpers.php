<?php

declare(strict_types=1);

function e(?string $texto): string
{
    return htmlspecialchars((string) $texto, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function config(string $clave, mixed $defecto = null): mixed
{
    $config = $GLOBALS['config'] ?? [];
    return $config[$clave] ?? $defecto;
}

function redirect(string $ruta): never
{
    header('Location: ' . $ruta, true, 303);
    exit;
}

function rutaSegura(?string $volver): string
{
    if ($volver !== null && str_starts_with($volver, '/') && !str_starts_with($volver, '//')) {
        return $volver;
    }
    return '/mis-disenos';
}

function csrfCampo(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(\App\Core\Csrf::token()) . '">';
}

function usuarioActual(): ?array
{
    return \App\Core\Auth::usuario();
}
