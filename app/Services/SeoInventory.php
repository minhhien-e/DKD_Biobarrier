<?php

class SeoInventory
{
    public const TYPES = [
        'page' => 'Trang cố định', 'product' => 'Sản phẩm', 'category' => 'Danh mục sản phẩm', 'news' => 'Bài viết',
        'news_category' => 'Danh mục tin tức',
    ];
    public const ISSUES = [
        'description' => 'Thiếu mô tả',
        'duplicate_title' => 'Trùng tiêu đề SEO',
        'canonical' => 'Canonical không hợp lệ',
        'canonical_override' => 'Canonical trỏ sang URL khác',
        'schema' => 'JSON-LD đã lưu không hợp lệ',
        'metadata_off' => 'Đang tắt metadata tùy chỉnh',
        'schema_off' => 'Đang tắt schema',
        'noindex' => 'Đang đặt noindex',
        'duplicate_url' => 'URL trùng nội dung khác',
    ];

    public function __construct(
        private ProductRepositoryInterface $products,
        private CategoryRepositoryInterface $categories,
        private NewsRepositoryInterface $news,
        private SeoMetaServiceInterface $metadata,
        private SeoSchemaService $schema,
        private NewsCategoryRepository $newsCategories
    ) {
    }

    public function targets(): array
    {
        return [
            ...array_map(SeoTarget::page(...), array_keys(ContentSchema::schemaPages())),
            ...array_map(SeoTarget::entity(...), $this->products->findAll()),
            ...array_map(SeoTarget::entity(...), $this->categories->findAll()),
            ...array_map(SeoTarget::entity(...), $this->news->findAll()),
            ...array_map(SeoTarget::entity(...), $this->newsCategories->findAll()),
        ];
    }

    public static function isNoindex(string $robots): bool
    {
        $directives = preg_split('/[,\s]+/', strtolower($robots), -1, PREG_SPLIT_NO_EMPTY);
        return in_array('noindex', $directives, true) || in_array('none', $directives, true);
    }

    public function rows(): array
    {
        $schemas = $this->schema->findAllByTarget();
        return array_map(function (array $row) use ($schemas): array {
            $target = $row['target'];
            $schema = $schemas[$target->type->value][$target->key] ?? null;
            if ($schema?->isActive && !$this->schema->isValidDocument($schema->jsonLd)) {
                $row['issues'][] = 'schema';
            } elseif ($schema?->isActive === false) {
                $row['issues'][] = 'schema_off';
            }
            $row['schemaState'] = $schema === null ? 'Tự động' : ($schema->isActive ? 'Tùy chỉnh' : 'Đang tắt');
            return $row;
        }, $this->metadataRows());
    }

    public function metadataRows(): array
    {
        $targets = $this->targets();
        $metadata = $this->metadata->findForTargets($targets);
        $titles = [];
        $urls = array_count_values(array_map(static fn(SeoTarget $target): string => mb_strtolower($target->url, 'UTF-8'), $targets));
        $rows = [];
        foreach ($targets as $target) {
            $type = $target->type->value;
            $meta = $metadata[$type][$target->key] ?? null;
            $head = SeoHead::effective($target->defaults(), $meta, $target->entity);
            $title = mb_strtolower(trim($head['pageTitle']), 'UTF-8');
            $noindex = self::isNoindex($head['metaRobots']);
            if (!$noindex) {
                $titles[$title] = ($titles[$title] ?? 0) + 1;
            }
            $issues = [];
            if (trim($head['metaDescription']) === '') {
                $issues[] = 'description';
            }
            if ($meta?->isActive && $meta->canonicalUrl !== '' && seo_absolute_url($meta->canonicalUrl, false) === null) {
                $issues[] = 'canonical';
            } elseif ($head['canonicalUrl'] !== $target->url) {
                $issues[] = 'canonical_override';
            }
            if ($noindex) {
                $issues[] = 'noindex';
            }
            if ($meta?->isActive === false) {
                $issues[] = 'metadata_off';
            }
            if ($urls[mb_strtolower($target->url, 'UTF-8')] > 1 || (($target->entity instanceof Category || $target->entity instanceof Product)
                && SlugGenerator::isReservedPublicSlug($target->entity->slug))) {
                $issues[] = 'duplicate_url';
            }
            $rows[] = [
                'target' => $target,
                'head' => $head,
                'titleKey' => $title,
                'issues' => $issues,
                'metadataState' => $meta === null || $meta->isGenerated ? 'Tự động' : 'Tùy chỉnh',
                'metadataActive' => $meta?->isActive ?? true,
            ];
        }
        foreach ($rows as &$row) {
            if (!in_array('noindex', $row['issues'], true) && ($titles[$row['titleKey']] ?? 0) > 1) {
                $row['issues'][] = 'duplicate_title';
            }
            unset($row['titleKey']);
        }
        unset($row);
        return $rows;
    }
}
