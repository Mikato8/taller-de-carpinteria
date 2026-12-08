<?php

declare(strict_types=1);

use App\Core\Env;

return [
    'nombre' => 'TallerAbierto',
    'version' => '0.36.0-fase2',
    'kernel' => '1.0.0',
    'entorno' => Env::get('APP_ENV', 'production') ?: 'production',
    'debug' => filter_var(Env::get('APP_DEBUG', 'false'), FILTER_VALIDATE_BOOLEAN),
    'url' => Env::get('APP_URL', '') ?: '',
    'zona' => Env::get('APP_ZONA', 'America/Mexico_City') ?: 'America/Mexico_City',
];
