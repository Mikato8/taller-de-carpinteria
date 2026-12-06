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
