<?php

declare(strict_types=1);

use App\Core\Env;

if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__));
}

require BASE_PATH . '/app/autoload.php';
require BASE_PATH . '/app/helpers.php';

Env::load([
    BASE_PATH . '/.env',
    BASE_PATH . '/.env.local',
    dirname(BASE_PATH) . '/.env',
]);

$GLOBALS['config'] = require BASE_PATH . '/config/app.php';

date_default_timezone_set((string) config('zona', 'America/Mexico_City'));

error_reporting(E_ALL);
ini_set('display_errors', config('debug', true) ? '1' : '0');
ini_set('log_errors', '1');
$logDir = BASE_PATH . '/storage/logs';
if (!is_dir($logDir)) {
    @mkdir($logDir, 0775, true);
}
ini_set('error_log', $logDir . '/app-' . date('Y-m-d') . '.log');
