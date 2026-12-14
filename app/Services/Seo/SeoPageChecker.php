<?php

/**
 * Chạy thử 1 trang công khai nội bộ để kiểm tra thẻ <head> và JSON-LD thực tế trả về.
 */
class SeoPageChecker
{
    public function __construct(
        private Router $router,
        private CategoryRepositoryInterface $categories
    ) {
    }

    /** @return array<string, mixed> */
    public function check(SeoTarget $target): array
    {
        $urlPath = (string) (parse_url($target->url, PHP_URL_PATH) ?: '/');
        $this->assertPublicRoute($target, $urlPath);

        [$status, $html] = $this->renderPageHtml($urlPath);
        $head = $this->extractHeadTags($html);

        return [
            'status' => $status,
            ...$head,
            'categoryCollision' => $target->entity instanceof Product
                && $this->categories->findBySlug($target->entity->slug, $target->entity->languageCode) !== null,
            'checkedAt' => date('d/m/Y H:i:s'),
        ];
    }

    private function assertPublicRoute(SeoTarget $target, string $urlPath): void
    {
        $routePath = RequestLanguage::routePath(normalize_request_path($urlPath));

        if ($target->entity instanceof NewsCategory) {
            $isValid = preg_match('#^/tin-tuc/danh-muc/[^/]+$#D', $routePath) === 1;
        } elseif ($target->entity instanceof News) {
            $isValid = preg_match('#^/tin-tuc/[^/]+$#D', $routePath) === 1;
        } elseif ($target->entity !== null) {
            $isValid = preg_match('#^/[^/]+$#D', $routePath) === 1;
        } else {
            [$pageKey] = ContentSchema::parsePageTargetKey($target->key);
            $isValid = $routePath === (ContentSchema::schemaPages()[$pageKey]['path'] ?? null);
        }

        if (!$isValid) {
            throw new ValidationException(Translator::translate('validation.public_url_mismatch'));
        }
    }

    /** @return array{0: int, 1: string} [httpStatus, html] */
    private function renderPageHtml(string $urlPath): array
    {
        $previousUri = $_SERVER['REQUEST_URI'] ?? null;
        $previousQuery = $_GET;
        $previousStatus = http_response_code();

        $_SERVER['REQUEST_URI'] = $urlPath;
        $_GET = [];
        http_response_code(200);
        ob_start();

        try {
            $this->router->dispatch('GET', $urlPath);
            $html = (string) ob_get_contents();
            $status = (int) http_response_code();
        } finally {
            ob_end_clean();
            $_GET = $previousQuery;
            if ($previousUri === null) {
                unset($_SERVER['REQUEST_URI']);
            } else {
                $_SERVER['REQUEST_URI'] = $previousUri;
            }
            http_response_code($previousStatus ?: 200);
            header_remove('Location');
        }

        return [$status, $html];
    }

    /** @return array<string, mixed> */
    private function extractHeadTags(string $html): array
    {
        $document = new DOMDocument();
        $document->loadHTML(
            $html !== '' ? $html : '<html><head></head><body></body></html>',
            LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING
        );
        $xpath = new DOMXPath($document);

        $schemas = [];
        foreach ($xpath->query('//head/script[@type="application/ld+json"]') as $node) {
            $json = json_decode($node->textContent, true);
            $schemas[] = [
                'valid' => is_array($json) && $json !== [],
                'types' => self::extractJsonLdTypes($json),
            ];
        }

        return [
            'title' => trim($xpath->evaluate('string(//head/title)')),
            'description' => trim($xpath->evaluate('string(//head/meta[@name="description"]/@content)')),
            'canonical' => trim($xpath->evaluate('string(//head/link[@rel="canonical"]/@href)')),
            'robots' => trim($xpath->evaluate('string(//head/meta[@name="robots"]/@content)')),
            'ogTitle' => trim($xpath->evaluate('string(//head/meta[@property="og:title"]/@content)')),
            'ogDescription' => trim($xpath->evaluate('string(//head/meta[@property="og:description"]/@content)')),
            'ogImage' => trim($xpath->evaluate('string(//head/meta[@property="og:image"]/@content)')),
            'schema' => $schemas,
        ];
    }

    /** @return list<string> */
    private static function extractJsonLdTypes(mixed $node): array
    {
        if (!is_array($node)) {
            return [];
        }
        if (array_is_list($node)) {
            return array_values(array_unique(array_merge(...array_map(self::extractJsonLdTypes(...), $node))));
        }

        $types = array_filter((array) ($node['@type'] ?? []), 'is_string');
        return array_values(array_unique([...$types, ...self::extractJsonLdTypes($node['@graph'] ?? [])]));
    }
}
