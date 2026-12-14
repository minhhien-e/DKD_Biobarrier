<?php

if (PHP_SAPI === 'cli-server') {
    $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $file = realpath(__DIR__ . rawurldecode($path ?: '/'));
    $assets = realpath(__DIR__ . '/assets') . DIRECTORY_SEPARATOR;
    if (
        $file !== false && is_file($file)
        && (str_starts_with($file, $assets) || $file === __DIR__ . DIRECTORY_SEPARATOR . 'robots.txt')
    ) {
        return false;
    }
}

require_once __DIR__ . '/config/config.php';
$container = require APP_PATH . '/DI/bindings.php';
$container->make(LanguageMiddleware::class)->handle();
require_once __DIR__ . '/routes/web.php';
