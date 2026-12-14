<?php

if (!function_exists('clean_path')) {
    /**
     * Rút gọn mọi đường dẫn/slug về đúng 1 cấp cuối cùng (VD: "/san-pham/product-1" -> "product-1").
     */
    function clean_path(string $path = ''): string
    {
        $parsed = parse_url(trim($path), PHP_URL_PATH) ?: '';
        $trimmed = trim($parsed, '/');
        if ($trimmed === '') {
            return '';
        }

        $segments = explode('/', $trimmed);
        return (string) end($segments);
    }
}

if (!function_exists('url')) {
    /**
     * Tạo URL 1 cấp từ bất kỳ path/slug nào (VD: url('/san-pham/product-1') -> APP_URL/product-1).
     */
    function url(string $path = ''): string
    {
        $segment = clean_path($path);
        return $segment === '' ? APP_URL . '/' : APP_URL . '/' . $segment;
    }
}

if (!function_exists('normalize_request_path')) {
    function normalize_request_path(?string $uri = null): string
    {
        $path = parse_url($uri ?? ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/';
        $scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
        if ($scriptDir !== '' && $scriptDir !== '.' && ($path === $scriptDir || str_starts_with($path, $scriptDir . '/'))) {
            $path = substr($path, strlen($scriptDir));
        }

        return rtrim((string) preg_replace('#^/index\.php(?=/|$)#', '', $path), '/') ?: '/';
    }
}

function public_url(string $path = '/', ?string $language = null): string
{
    $prefix = $language ?? RequestLanguage::current();
    $localized = LocalizedRoutes::toLocalizedPath($path, $prefix);
    return APP_URL . '/' . $prefix . ($localized === '/' ? '/' : $localized);
}

function public_menu_url(string $link): string
{
    $path = $link;
    if ($path === APP_URL || str_starts_with($path, APP_URL . '/')) {
        $path = substr($path, strlen(APP_URL)) ?: '/';
    }
    if (!str_starts_with($path, '/') || str_starts_with($path, '//')
        || str_contains($path, '\\') || preg_match('~^/(?:admin|assets)(?:/|[?#]|$)~', $path)
        || RequestLanguage::fromPath(parse_url($path, PHP_URL_PATH) ?: '/') !== null) {
        return $link;
    }

    return public_url($path);
}

function entity_url(Category|Product|News|NewsCategory $entity): string
{
    $path = match (true) {
        $entity instanceof NewsCategory => '/tin-tuc/danh-muc/' . rawurlencode($entity->slug),
        $entity instanceof News => '/tin-tuc/' . rawurlencode($entity->slug),
        default => '/' . rawurlencode($entity->slug),
    };
    return public_url($path, $entity->languageCode);
}

function seo_absolute_url(string $value, bool $allowFragment = true): ?string
{
    $value = trim($value);
    if ($value === '' || preg_match('/[\x00-\x20\x7f]/', $value) || str_contains($value, '\\')) {
        return null;
    }

    $parts = parse_url($value);
    if ($parts === false || (!$allowFragment && isset($parts['fragment']))) {
        return null;
    }

    if (isset($parts['scheme'])) {
        return in_array(strtolower($parts['scheme']), ['http', 'https'], true) && !empty($parts['host'])
            && !isset($parts['user']) && !isset($parts['pass']) ? $value : null;
    }

    if (str_starts_with($value, '//') || empty($parts['path'])) {
        return null;
    }

    return APP_URL . '/' . ltrim($value, '/');
}

function local_referer_url(string $value): ?string
{
    if (filter_var($value, FILTER_VALIDATE_URL) === false || str_contains($value, '\\')) {
        return null;
    }

    $target = parse_url($value);
    $app = parse_url(APP_URL);
    $scheme = strtolower($app['scheme'] ?? '');
    if (!in_array($scheme, ['http', 'https'], true) || strtolower($target['scheme'] ?? '') !== $scheme
        || strcasecmp($target['host'] ?? '', $app['host'] ?? '') !== 0
        || isset($target['user']) || isset($target['pass'])) {
        return null;
    }

    $defaultPort = $scheme === 'https' ? 443 : 80;
    if (($target['port'] ?? $defaultPort) !== ($app['port'] ?? $defaultPort)) {
        return null;
    }

    $path = rawurldecode($target['path'] ?? '/');
    $basePath = rtrim(rawurldecode($app['path'] ?? ''), '/');
    if (str_contains($path, '\\') || str_starts_with($path, '//')
        || preg_match('~[\x00-\x1f\x7f]|(?:^|/)\.{1,2}(?:/|$)~', $path)
        || ($path !== $basePath && !str_starts_with($path, $basePath . '/'))) {
        return null;
    }

    return $value;
}
