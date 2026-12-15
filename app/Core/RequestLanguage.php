<?php

final class RequestLanguage
{
    public const DEFAULT = 'vi';

    private static LanguageService $languages;

    public static function configure(LanguageService $languages): void
    {
        self::$languages = $languages;
    }

    public static function current(): string
    {
        return self::fromPath(normalize_request_path())?->code ?? self::DEFAULT;
    }

    public static function preferred(?string $header = null, ?string $cookie = null): string
    {
        $candidate = is_string($cookie) ? self::$languages->find($cookie) : null;
        if ($candidate !== null) return $candidate->code;

        foreach (explode(',', $header ?? '') as $part) {
            $code = strtolower(trim(explode(';', $part, 2)[0]));
            $code = explode('-', $code, 2)[0];
            if ($code !== '' && $code !== '*' && self::$languages->find($code) !== null) {
                return $code;
            }
        }

        return self::DEFAULT;
    }

    public static function isNonLocalizedPath(string $path): bool
    {
        return $path === '/robots.txt' || $path === '/sitemap.xml'
            || $path === '/admin' || str_starts_with($path, '/admin/')
            || str_starts_with($path, '/api/')
            || str_starts_with($path, '/assets/');
    }

    public static function fromPath(string $path): ?Language
    {
        $prefix = explode('/', ltrim($path, '/'), 2)[0];

        return $prefix === '' ? null : self::$languages->find($prefix);
    }

    public static function routePath(string $path): string
    {
        $lang = self::fromPath($path);
        if ($lang === null) {
            return LocalizedRoutes::toInternalPath($path, self::DEFAULT);
        }

        $stripped = '/' . (explode('/', ltrim($path, '/'), 2)[1] ?? '');
        return LocalizedRoutes::toInternalPath($stripped, $lang->code);
    }

    public static function htmlCode(string $code): string
    {
        return self::$languages->find($code)?->htmlTag() ?? $code;
    }
}
