<?php

class SeoHead
{
    public static function defaults(string $pageKey, ?BaseEntity $entity = null): array
    {
        $code = $entity->languageCode ?? RequestLanguage::current();
        $parameters = ['name' => $entity->name ?? '', 'brand' => APP_NAME];
        $t = static fn(string $key): string => Translator::translate($key, $parameters, $code);
        [$title, $description, $image] = match (true) {
            $entity instanceof Product => [
                $entity->name,
                $entity->shortDescription !== '' ? $entity->shortDescription : $t('seo.product_description'),
                $entity->image,
            ],
            $entity instanceof Category => [
                $entity->name, $t('seo.category_description'), '',
            ],
            $entity instanceof NewsCategory => [
                $entity->name,
                $entity->description !== '' ? $entity->description : $t('seo.news_category_description'),
                $entity->image,
            ],
            $entity instanceof News => [$entity->title, $entity->description, $entity->image],
            $pageKey === 'gioi-thieu' => [$t('about.title'), $t('seo.about_description'), ''],
            $pageKey === 'san-pham' => [$t('product.catalog.title'), $t('seo.products_description'), ''],
            $pageKey === HOME_PAGE_KEY => ['', $t('seo.home_description'), ''],
            default => ['', '', ''],
        };

        return [
            'pageTitle' => $title === '' ? APP_NAME : $title . ' - ' . APP_NAME,
            'metaDescription' => $description,
            'ogImage' => $image,
        ];
    }

    public static function effective(array $defaults, ?SeoMeta $meta, ?BaseEntity $entity = null): array
    {
        if ($meta?->isActive) {
            $canonical = seo_absolute_url($meta->canonicalUrl, allowFragment: false) ?? '';
            if ($entity instanceof News && $canonical === url($entity->slug)) {
                $canonical = entity_url($entity);
            }
            $defaults = array_replace($defaults, array_filter([
                'pageTitle' => $meta->title,
                'metaDescription' => $meta->description,
                'canonicalUrl' => $canonical,
                'metaRobots' => $meta->robots,
                'ogTitle' => $meta->ogTitle,
                'ogDescription' => $meta->ogDescription,
                'ogImage' => $meta->ogImage,
            ], static fn(string $value): bool => $value !== ''));
        }
        return $defaults + [
            'metaRobots' => '',
            'ogTitle' => $defaults['pageTitle'],
            'ogDescription' => $defaults['metaDescription'],
        ];
    }
}
