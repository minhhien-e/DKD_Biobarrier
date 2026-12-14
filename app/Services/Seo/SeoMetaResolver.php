<?php

/**
 * Tính toán và gộp các thẻ SEO cho phần <head> (giá trị mặc định + bản ghi SeoMeta tùy chỉnh).
 */
class SeoMetaResolver
{
    /** @return array{pageTitle: string, metaDescription: string, ogImage: string} */
    public static function buildDefaults(string $pageKey, ?BaseEntity $entity = null): array
    {
        [$cleanPageKey, $pageLanguage] = ContentSchema::parsePageTargetKey($pageKey);
        $language = $entity->languageCode ?? ($pageKey !== '' ? $pageLanguage : RequestLanguage::current());
        $params = ['name' => $entity->name ?? '', 'brand' => APP_NAME];
        $t = static fn(string $key): string => Translator::translate($key, $params, $language);

        [$title, $description, $image] = match (true) {
            $entity instanceof Product => [
                $entity->name,
                $entity->shortDescription !== '' ? $entity->shortDescription : $t('seo.product_description'),
                $entity->image,
            ],
            $entity instanceof Category => [
                $entity->name,
                $t('seo.category_description'),
                '',
            ],
            $entity instanceof NewsCategory => [
                $entity->name,
                $entity->description !== '' ? $entity->description : $t('seo.news_category_description'),
                $entity->image,
            ],
            $entity instanceof News => [
                $entity->title,
                $entity->description,
                $entity->image,
            ],
            $cleanPageKey === 'gioi-thieu' => [$t('about.title'), $t('seo.about_description'), ''],
            $cleanPageKey === 'san-pham' => [$t('product.catalog.title'), $t('seo.products_description'), ''],
            $cleanPageKey === HOME_PAGE_KEY => ['', $t('seo.home_description'), ''],
            default => ['', '', ''],
        };

        return [
            'pageTitle' => $title === '' ? APP_NAME : $title . ' - ' . APP_NAME,
            'metaDescription' => $description,
            'ogImage' => $image,
        ];
    }

    /**
     * Gộp giá trị mặc định với SeoMeta tùy chỉnh (nếu đang bật) thành bộ thẻ <head> cuối cùng.
     *
     * @param array<string, mixed> $defaults
     * @return array<string, mixed>
     */
    public static function resolve(array $defaults, ?SeoMeta $meta, ?BaseEntity $entity = null): array
    {
        $resolved = $defaults;

        if ($meta?->isActive) {
            $canonical = seo_absolute_url($meta->canonicalUrl, allowFragment: false) ?? '';
            if ($entity instanceof News && $canonical === url($entity->slug)) {
                $canonical = entity_url($entity);
            }

            $overrides = array_filter([
                'pageTitle' => $meta->title,
                'metaDescription' => $meta->description,
                'canonicalUrl' => $canonical,
                'metaRobots' => $meta->robots,
                'ogTitle' => $meta->ogTitle,
                'ogDescription' => $meta->ogDescription,
                'ogImage' => $meta->ogImage,
            ], static fn(string $value): bool => $value !== '');

            $resolved = array_replace($resolved, $overrides);
        }

        return $resolved + [
            'metaRobots' => '',
            'ogTitle' => $resolved['pageTitle'],
            'ogDescription' => $resolved['metaDescription'],
        ];
    }
}
