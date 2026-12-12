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

    public static function fromPath(string $path): ?Language
    {
        $prefix = explode('/', ltrim($path, '/'), 2)[0];

        return $prefix === '' ? null : self::$languages->find($prefix);
    }

    public static function routePath(string $path): string
    {
        if (self::fromPath($path) === null) {
            return $path;
        }

        return '/' . (explode('/', ltrim($path, '/'), 2)[1] ?? '');
    }

    public static function htmlCode(string $code): string
    {
        return self::$languages->find($code)?->htmlTag() ?? $code;
    }
}
