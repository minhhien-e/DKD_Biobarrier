<?php

class SeoHead
{
    public static function defaults(string $pageKey, ?BaseEntity $entity = null): array
    {
        [$title, $description, $image] = match (true) {
            $entity instanceof Product => [
                $entity->name,
                $entity->shortDescription !== '' ? $entity->shortDescription : 'Thông tin chi tiết sản phẩm ' . $entity->name . ' của ' . APP_NAME . '.',
                $entity->image,
            ],
            $entity instanceof Category => [
                $entity->name, 'Sản phẩm chăm sóc da thuộc nhóm ' . $entity->name . ' của ' . APP_NAME . '.', '',
            ],
            $entity instanceof NewsCategory => [
                $entity->name,
                $entity->description !== '' ? $entity->description : 'Tin tức thuộc danh mục ' . $entity->name . ' của ' . APP_NAME . '.',
                $entity->image,
            ],
            $entity instanceof News => [$entity->title, $entity->description, $entity->image],
            $pageKey === 'gioi-thieu' => ['Giới thiệu', 'Tìm hiểu về ' . APP_NAME . ', hành trình phát triển và các giải pháp chăm sóc da.', ''],
            $pageKey === 'san-pham' => ['Tất cả sản phẩm', 'Khám phá các sản phẩm chăm sóc da của ' . APP_NAME . '.', ''],
            $pageKey === HOME_PAGE_KEY => ['', HOME_META_DESCRIPTION, ''],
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
