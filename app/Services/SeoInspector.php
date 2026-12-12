<?php

class SeoInspector
{
    public function __construct(private Router $router, private CategoryRepositoryInterface $categories)
    {
    }

    public function check(SeoTarget $target): array
    {
        $url = parse_url($target->url, PHP_URL_PATH);
        $path = RequestLanguage::routePath(normalize_request_path(is_string($url) ? $url : '/'));
        if ($target->entity instanceof NewsCategory) {
            $publicRoute = preg_match('#^/tin-tuc/danh-muc/[^/]+$#D', $path) === 1;
        } elseif ($target->entity instanceof News) {
            $publicRoute = preg_match('#^/tin-tuc/[^/]+$#D', $path) === 1;
        } elseif ($target->entity !== null) {
            $publicRoute = preg_match('#^/[^/]+$#D', $path) === 1
                && !SlugGenerator::isReservedPublicSlug(substr($path, 1));
        } else {
            $publicRoute = $path === (ContentSchema::schemaPages()[$target->key]['path'] ?? null);
        }
        if (!$publicRoute) {
            throw new ValidationException(Translator::translate('validation.public_url_mismatch'));
        }

        $previousUri = $_SERVER['REQUEST_URI'] ?? null;
        $previousQuery = $_GET;
        $previousStatus = http_response_code();
        $_SERVER['REQUEST_URI'] = $url;
        $_GET = [];
        http_response_code(200);
        ob_start();
        try {
            $this->router->dispatch('GET', $url);
            $html = ob_get_contents();
            $status = http_response_code();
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

        $document = new DOMDocument();
        $document->loadHTML($html ?: '<html><head></head><body></body></html>', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new DOMXPath($document);
        $schema = [];
        foreach ($xpath->query('//head/script[@type="application/ld+json"]') as $node) {
            $json = json_decode($node->textContent, true);
            $schema[] = ['valid' => is_array($json) && $json !== [], 'types' => self::schemaTypes($json)];
        }
        return [
            'status' => $status,
            'title' => trim($xpath->evaluate('string(//head/title)')),
            'description' => trim($xpath->evaluate('string(//head/meta[@name="description"]/@content)')),
            'canonical' => trim($xpath->evaluate('string(//head/link[@rel="canonical"]/@href)')),
            'robots' => trim($xpath->evaluate('string(//head/meta[@name="robots"]/@content)')),
            'ogTitle' => trim($xpath->evaluate('string(//head/meta[@property="og:title"]/@content)')),
            'ogDescription' => trim($xpath->evaluate('string(//head/meta[@property="og:description"]/@content)')),
            'ogImage' => trim($xpath->evaluate('string(//head/meta[@property="og:image"]/@content)')),
            'schema' => $schema,
            'categoryCollision' => $target->entity instanceof Product
                && $this->categories->findBySlug($target->entity->slug, $target->entity->languageCode) !== null,
            'checkedAt' => date('d/m/Y H:i:s'),
        ];
    }

    private static function schemaTypes(mixed $node): array
    {
        if (!is_array($node)) {
            return [];
        }
        if (array_is_list($node)) {
            return array_values(array_unique(array_merge(...array_map(self::schemaTypes(...), $node))));
        }
        $types = array_filter((array) ($node['@type'] ?? []), 'is_string');
        return array_values(array_unique([...$types, ...self::schemaTypes($node['@graph'] ?? [])]));
    }
}
