<?php
declare(strict_types=1);

define('APP_DIR', __DIR__);
define('PUBLIC_DIR', dirname(__DIR__));
define('STORAGE_DIR', PUBLIC_DIR . '/storage');
define('UPLOAD_DIR', PUBLIC_DIR . '/uploads');

$configFile = is_file(APP_DIR . '/config.local.php')
    ? APP_DIR . '/config.local.php'
    : APP_DIR . '/config.php';

if (!is_file($configFile)) {
    http_response_code(503);
    exit('Site configuration missing. Copy app/config.sample.php to app/config.local.php for local use.');
}
$GLOBALS['config'] = require $configFile;

function config(string $key, mixed $default = null): mixed
{
    $value = $GLOBALS['config'];
    foreach (explode('.', $key) as $part) {
        if (!is_array($value) || !array_key_exists($part, $value)) {
            return $default;
        }
        $value = $value[$part];
    }
    return $value;
}

date_default_timezone_set((string)config('timezone', 'Asia/Makassar'));
if (function_exists('mb_internal_encoding')) {
    mb_internal_encoding('UTF-8');
}

if (config('debug')) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    if (!is_dir(STORAGE_DIR . '/logs')) {
        @mkdir(STORAGE_DIR . '/logs', 0755, true);
    }
    ini_set('error_log', STORAGE_DIR . '/logs/php-error.log');
}

require APP_DIR . '/helpers.php';
require APP_DIR . '/db.php';
require APP_DIR . '/image.php';
require APP_DIR . '/mail.php';
require APP_DIR . '/auth.php';
require APP_DIR . '/catalog.php';
require APP_DIR . '/cart.php';
require APP_DIR . '/orders.php';
