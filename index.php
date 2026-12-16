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
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || str_starts_with(APP_URL, 'https://'),
]);
$container = require APP_PATH . '/DI/bindings.php';
$container->make(LanguageMiddleware::class)->handle();
require_once __DIR__ . '/routes/web.php';
