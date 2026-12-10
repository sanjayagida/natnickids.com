<?php
declare(strict_types=1);

// Built-in PHP dev server static file passthrough
if (PHP_SAPI === 'cli-server') {
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $full = __DIR__ . $path;
    if ($path !== '/' && is_file($full)) {
        return false;
    }
}

require __DIR__ . '/app/bootstrap.php';
require APP_DIR . '/site.php';

site_dispatch();
