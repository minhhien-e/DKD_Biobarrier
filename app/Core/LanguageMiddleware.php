<?php

/** Resolves the public language once, before routing. */
final class LanguageMiddleware
{
    public function handle(): void
    {
        $path = normalize_request_path();
        if (RequestLanguage::isNonLocalizedPath($path)) {
            return;
        }

        // Do not redirect non-idempotent requests to a different URL.
        if (!in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD'], true)) {
            return;
        }

        $query = $_SERVER['QUERY_STRING'] ?? '';
        $lang = RequestLanguage::fromPath($path);

        if ($lang !== null) {
            $stripped = '/' . trim(explode('/', ltrim($path, '/'), 2)[1] ?? '', '/');
            $internal = LocalizedRoutes::toInternalPath($stripped, $lang->code);
            $canonical = LocalizedRoutes::toLocalizedPath($internal, $lang->code);

            // Chuyển hướng chuẩn hóa URL nếu truy cập bằng path cũ/alias (VD: /en/gioi-thieu -> /en/introduce)
            if ($canonical !== $stripped) {
                $location = public_url($internal, $lang->code) . ($query === '' ? '' : '?' . $query);
                header('Location: ' . $location, true, 301);
                exit;
            }
            return;
        }

        $code = RequestLanguage::preferred(
            $_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '',
            $_COOKIE['language'] ?? null
        );

        $location = public_url($path, $code) . ($query === '' ? '' : '?' . $query);
        header('Location: ' . $location, true, 302);
        exit;
    }
}
