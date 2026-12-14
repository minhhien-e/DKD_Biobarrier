<?php

/** Resolves the public language once, before routing. */
final class LanguageMiddleware
{
    public function handle(): void
    {
        $path = normalize_request_path();
        if (RequestLanguage::isNonLocalizedPath($path) || RequestLanguage::fromPath($path) !== null) {
            return;
        }

        // Do not redirect non-idempotent requests to a different URL.
        if (!in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD'], true)) {
            return;
        }

        $code = RequestLanguage::preferred(
            $_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '',
            $_COOKIE['language'] ?? null
        );

        $query = $_SERVER['QUERY_STRING'] ?? '';
        $location = public_url($path, $code) . ($query === '' ? '' : '?' . $query);
        header('Location: ' . $location, true, 302);
        exit;
    }

}
