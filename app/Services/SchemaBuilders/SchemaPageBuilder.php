<?php

/** @implements SchemaBuilder<BaseEntity> */
class SchemaPageBuilder implements SchemaBuilder
{
    public function __construct(
        private ContentServiceInterface $contentService,
        private SeoMetaServiceInterface $seoMetaService
    ) {
    }

    public function getType(): SeoSchemaType
    {
        return SeoSchemaType::Page;
    }

    public function build(?BaseEntity $entity, string $targetKey = ''): array
    {
        $page = ContentSchema::schemaPages()[$targetKey] ?? [];
        $path = $page['path'] ?? '/' . ltrim($targetKey, '/');
        $label = $page['label'] ?? ucwords(str_replace('-', ' ', basename($path)));
        $section = $page['section'] ?? $targetKey . '_schema';
        $settings = $this->contentService->getSection($section);
        $settings = $settings?->isVisible ? $settings : null;
        $siteSettings = $section === ContentSchema::HOME_SCHEMA_KEY
            ? $settings
            : $this->contentService->getSection(ContentSchema::HOME_SCHEMA_KEY);
        $siteSettings = $siteSettings?->isVisible ? $siteSettings : null;
        $pageMeta = (array) $settings?->getMeta('webpage', []);
        $seo = $this->seoMetaService->findByPageKey($targetKey);
        $content = isset($page['imageSection']) ? $this->contentService->getSection($page['imageSection']) : null;
        $siteUrl = rtrim(APP_URL, '/') . '/';
        $url = seo_absolute_url($seo?->canonicalUrl ?? '', allowFragment: false) ?? rtrim(APP_URL, '/') . $path;
        $image = seo_absolute_url((string) ($pageMeta['primaryImageUrl'] ?? ''))
            ?? seo_absolute_url($seo?->ogImage ?? '')
            ?? seo_absolute_url($content?->image ?? '');
        $description = trim((string) ($pageMeta['description'] ?? '')) ?: trim($seo?->description ?? '');
        $language = trim((string) $settings?->getMeta('inLanguage', ''))
            ?: (trim((string) $siteSettings?->getMeta('inLanguage', '')) ?: 'vi-VN');
        [$website, $organization] = $this->siteNodes($siteSettings, $siteUrl);

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'WebPage',
            '@id' => $url . '#webpage',
            'url' => $url,
            'name' => trim($settings?->title ?? '') ?: (trim($seo?->title ?? '') ?: ($label ?: APP_NAME)),
            'description' => $description ?: ($page['description'] ?? trim($content?->subtitle ?? '')),
            'inLanguage' => $language,
            'isPartOf' => $website,
            'about' => $organization,
            'publisher' => ['@id' => $organization['@id']],
            'datePublished' => $this->date((string) ($pageMeta['datePublished'] ?? '')),
            'dateModified' => $this->date((string) ($pageMeta['dateModified'] ?? '')),
            'breadcrumb' => $this->breadcrumb($siteUrl, $url, $label),
            'primaryImageOfPage' => $image === null ? null : ['@type' => 'ImageObject', 'url' => $image],
        ], static fn($value): bool => $value !== null && $value !== '');
    }

    private function breadcrumb(string $siteUrl, string $url, string $label): ?array
    {
        if (rtrim($url, '/') === rtrim($siteUrl, '/')) {
            return null;
        }

        return [
            '@type' => 'BreadcrumbList',
            '@id' => $url . '#breadcrumb',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Trang chủ', 'item' => $siteUrl],
                ['@type' => 'ListItem', 'position' => 2, 'name' => $label, 'item' => $url],
            ],
        ];
    }

    /** @return array{0: array, 1: array} */
    private function siteNodes(?ContentSection $settings, string $siteUrl): array
    {
        $company = $this->contentService->getSection('company_information');
        $website = (array) $settings?->getMeta('website', []);
        $organization = (array) $settings?->getMeta('organization', []);
        $organizationId = $siteUrl . '#organization';
        $logoUrl = seo_absolute_url((string) ($organization['logoUrl'] ?? '')) ?? seo_absolute_url($company?->image ?? '');
        $email = filter_var(trim((string) ($organization['email'] ?? '')), FILTER_VALIDATE_EMAIL)
            ?: filter_var($this->contact($company, 'email', 'mailto'), FILTER_VALIDATE_EMAIL);
        $phone = $this->telephone((string) ($organization['telephone'] ?? ''))
            ?? $this->telephone($this->contact($company, 'hotline', 'tel'));
        $keepValue = static fn($value): bool => $value !== null && $value !== '' && $value !== [];

        return [
            array_filter([
                '@type' => 'WebSite',
                '@id' => $siteUrl . '#website',
                'url' => $siteUrl,
                'name' => trim((string) ($website['name'] ?? '')) ?: APP_NAME,
                'alternateName' => trim((string) ($website['alternateName'] ?? '')) ?: trim((string) $company?->getMeta('alternateName', '')),
                'inLanguage' => trim((string) $settings?->getMeta('inLanguage', '')) ?: 'vi-VN',
                'publisher' => ['@id' => $organizationId],
            ], $keepValue),
            array_filter([
                '@type' => 'Organization',
                '@id' => $organizationId,
                'name' => trim((string) ($organization['name'] ?? '')) ?: (trim($company?->title ?? '') ?: APP_NAME),
                'url' => $siteUrl,
                'logo' => $logoUrl === null ? null : ['@type' => 'ImageObject', 'url' => $logoUrl],
                'email' => $email ?: null,
                'telephone' => $phone,
                'sameAs' => $this->socialProfiles((array) ($organization['sameAs'] ?? []))
                    ?: $this->socialProfiles((array) $company?->getMeta('socials', [])),
            ], $keepValue),
        ];
    }

    private function contact(?ContentSection $company, string $key, string $scheme): string
    {
        $contact = $company?->getMeta($key, []);
        $uri = trim((string) ($contact['url'] ?? ''));
        $prefix = $scheme . ':';

        return str_starts_with(strtolower($uri), $prefix)
            ? trim(explode('?', substr($uri, strlen($prefix)), 2)[0])
            : trim((string) ($contact['text'] ?? ''));
    }

    private function telephone(string $value): ?string
    {
        $phone = preg_replace('/[^0-9+]/', '', $value);

        return preg_match('/^\+?\d{7,15}$/D', $phone) ? $phone : null;
    }

    /** @return string[] */
    private function socialProfiles(array $socials): array
    {
        $profiles = [];
        foreach ($socials as $social) {
            $url = trim((string) ($social['url'] ?? ''));
            $parts = parse_url($url);
            if (!empty($parts['host']) && (trim($parts['path'] ?? '', '/') !== '' || !empty($parts['query']))
                && seo_absolute_url($url) !== null) {
                $profiles[] = $url;
            }
        }

        return array_values(array_unique($profiles));
    }

    private function date(string $value): ?string
    {
        $value = trim($value);
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $value, $parts)) {
            return null;
        }

        return checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]) ? $value : null;
    }
}
