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

function entity_url(Category|Product|News|NewsCategory $entity): string
{
    return match (true) {
        $entity instanceof NewsCategory => APP_URL . '/tin-tuc/danh-muc/' . rawurlencode($entity->slug),
        $entity instanceof News => APP_URL . '/tin-tuc/' . rawurlencode($entity->slug),
        default => url($entity->slug),
    };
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
