<?php

/**
 * Dịch đường dẫn SEO theo từng ngôn ngữ dựa trên resources/lang/{code}/routes.php.
 * Thêm ngôn ngữ mới chỉ cần thêm file routes.php trong thư mục ngôn ngữ đó.
 */
final class LocalizedRoutes
{
    /** Đường dẫn nội bộ chuẩn dùng trong routes/web.php */
    private const INTERNAL_ROUTES = [
        'news_category' => '/tin-tuc/danh-muc',
        'news' => '/tin-tuc',
        'about' => '/gioi-thieu',
        'products' => '/san-pham',
    ];

    /** @var array<string, array<string, mixed>> */
    private static array $cache = [];

    /**
     * Chuyển path nội bộ sang URL SEO đẹp theo ngôn ngữ đích.
     * VD: toLocalizedPath('/gioi-thieu', 'en') -> '/about'
     *     toLocalizedPath('/tin-tuc/ipstar-2025', 'en') -> '/news/ipstar-2025'
     */
    public static function toLocalizedPath(string $path, string $language): string
    {
        [$cleanPath, $suffix] = self::splitSuffix($path);
        $map = self::load($language);

        foreach (self::INTERNAL_ROUTES as $key => $internal) {
            $localized = $map[$key] ?? $internal;
            if (!is_string($localized) || $localized === '') {
                continue;
            }
            if ($cleanPath === $internal) {
                return $localized . $suffix;
            }
            if (str_starts_with($cleanPath, $internal . '/')) {
                return $localized . substr($cleanPath, strlen($internal)) . $suffix;
            }
        }

        return $cleanPath . $suffix;
    }

    /**
     * Chuyển URL SEO đã dịch theo ngôn ngữ ngược về path nội bộ trong routes/web.php.
     * VD: toInternalPath('/about', 'en') -> '/gioi-thieu'
     *     toInternalPath('/introduce', 'en') -> '/gioi-thieu'
     *     toInternalPath('/news/category/skincare', 'en') -> '/tin-tuc/danh-muc/skincare'
     */
    public static function toInternalPath(string $path, string $language): string
    {
        [$cleanPath, $suffix] = self::splitSuffix($path);
        $map = self::load($language);

        $aliases = is_array($map['aliases'] ?? null) ? $map['aliases'] : [];
        if (isset($aliases[$cleanPath]) && is_string($aliases[$cleanPath])) {
            return $aliases[$cleanPath] . $suffix;
        }

        // Khớp route dài trước (news_category trước news)
        foreach (self::INTERNAL_ROUTES as $key => $internal) {
            $localized = $map[$key] ?? null;
            if (!is_string($localized) || $localized === '' || $localized === $internal) {
                continue;
            }
            if ($cleanPath === $localized) {
                return $internal . $suffix;
            }
            if (str_starts_with($cleanPath, $localized . '/')) {
                return $internal . substr($cleanPath, strlen($localized)) . $suffix;
            }
        }

        return $cleanPath . $suffix;
    }

    /** @return array<string, mixed> */
    private static function load(string $language): array
    {
        if (isset(self::$cache[$language])) {
            return self::$cache[$language];
        }

        $file = ROOT_PATH . '/resources/lang/' . $language . '/routes.php';
        $data = is_file($file) ? require $file : [];

        return self::$cache[$language] = is_array($data) ? $data : [];
    }

    /** @return array{0: string, 1: string} */
    private static function splitSuffix(string $path): array
    {
        $pos = strcspn($path, '?#');
        $rawPath = substr($path, 0, $pos);
        $suffix = substr($path, $pos);
        $normalized = '/' . trim($rawPath, '/');
        if ($normalized !== '/') {
            $normalized = rtrim($normalized, '/');
        }

        return [$normalized, $suffix];
    }
}
