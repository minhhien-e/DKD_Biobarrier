<?php

/**
 * Quét & kiểm kê tình trạng SEO (Metadata + Schema JSON-LD) trên toàn bộ URL của website.
 */
class SeoAuditService
{
    public const TYPES = [
        'page' => 'seo_admin.fixed_page',
        'product' => 'admin.products',
        'category' => 'admin.categories',
        'news' => 'seo_admin.article',
        'news_category' => 'admin.news_categories',
    ];

    public const ISSUES = [
        'description' => 'seo_admin.description',
        'duplicate_title' => 'seo_admin.duplicate_title',
        'canonical' => 'seo_admin.canonical',
        'canonical_override' => 'seo_admin.canonical_override',
        'schema' => 'seo_admin.schema',
        'metadata_off' => 'seo_admin.metadata_off',
        'schema_off' => 'seo_admin.schema_off',
        'noindex' => 'seo_admin.noindex',
        'duplicate_url' => 'seo_admin.duplicate_url',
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

    public static function isNoindex(string $robots): bool
    {
        $directives = preg_split('/[,\s]+/', strtolower($robots), -1, PREG_SPLIT_NO_EMPTY);
        return in_array('noindex', $directives, true) || in_array('none', $directives, true);
    }

    /**
     * Báo cáo SEO đầy đủ (Metadata + Schema JSON-LD) cho màn hình Tổng quan SEO Admin.
     *
     * @return list<array<string, mixed>>
     */
    public function auditAll(): array
    {
        $schemas = $this->schema->findAllByTarget();

        return array_map(
            fn(array $row): array => $this->attachSchemaAudit($row, $schemas),
            $this->auditMetadata()
        );
    }

    /**
     * Báo cáo Metadata cho từng URL (dùng cho cả Admin Audit và Sitemap XML).
     *
     * @return list<array<string, mixed>>
     */
    public function auditMetadata(): array
    {
        $targets = $this->collectTargets();
        $metadataByTarget = $this->metadata->findForTargets($targets);
        $urlCounts = array_count_values(array_map(
            static fn(SeoTarget $target): string => mb_strtolower($target->url, 'UTF-8'),
            $targets
        ));

        $titleCounts = [];
        $rows = [];

        foreach ($targets as $target) {
            $meta = $metadataByTarget[$target->type->value][$target->key] ?? null;
            $head = SeoMetaResolver::resolve($target->defaults(), $meta, $target->entity);
            $issues = $this->detectMetadataIssues($target, $meta, $head, $urlCounts);
            $titleKey = mb_strtolower(trim($head['pageTitle']), 'UTF-8');

            if (!in_array('noindex', $issues, true)) {
                $titleCounts[$titleKey] = ($titleCounts[$titleKey] ?? 0) + 1;
            }

            $rows[] = [
                'target' => $target,
                'head' => $head,
                'titleKey' => $titleKey,
                'issues' => $issues,
                'metadataState' => Translator::translate($meta === null || $meta->isGenerated ? 'admin.seo_auto' : 'admin.seo_custom'),
                'metadataActive' => $meta?->isActive ?? true,
            ];
        }

        return $this->attachDuplicateTitleIssues($rows, $titleCounts);
    }

    /** @return list<SeoTarget> */
    private function collectTargets(): array
    {
        return [
            ...array_map(SeoTarget::page(...), array_keys(ContentSchema::schemaPages())),
            ...array_map(SeoTarget::entity(...), $this->products->findAll()),
            ...array_map(SeoTarget::entity(...), $this->categories->findAll()),
            ...array_map(SeoTarget::entity(...), $this->news->findAll()),
            ...array_map(SeoTarget::entity(...), $this->newsCategories->findAll()),
        ];
    }

    /**
     * @param array<string, mixed> $head
     * @param array<string, int> $urlCounts
     * @return list<string>
     */
    private function detectMetadataIssues(SeoTarget $target, ?SeoMeta $meta, array $head, array $urlCounts): array
    {
        $issues = [];

        if (trim($head['metaDescription']) === '') {
            $issues[] = 'description';
        }
        if ($meta?->isActive && $meta->canonicalUrl !== '' && seo_absolute_url($meta->canonicalUrl, false) === null) {
            $issues[] = 'canonical';
        } elseif ($head['canonicalUrl'] !== $target->url) {
            $issues[] = 'canonical_override';
        }
        if (self::isNoindex($head['metaRobots'])) {
            $issues[] = 'noindex';
        }
        if ($meta?->isActive === false) {
            $issues[] = 'metadata_off';
        }
        if (($urlCounts[mb_strtolower($target->url, 'UTF-8')] ?? 0) > 1) {
            $issues[] = 'duplicate_url';
        }

        return $issues;
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @param array<string, int> $titleCounts
     * @return list<array<string, mixed>>
     */
    private function attachDuplicateTitleIssues(array $rows, array $titleCounts): array
    {
        foreach ($rows as &$row) {
            if (!in_array('noindex', $row['issues'], true) && ($titleCounts[$row['titleKey']] ?? 0) > 1) {
                $row['issues'][] = 'duplicate_title';
            }
            unset($row['titleKey']);
        }
        unset($row);

        return $rows;
    }

    /**
     * @param array<string, mixed> $row
     * @param array<string, array<string, SeoSchema>> $schemas
     * @return array<string, mixed>
     */
    private function attachSchemaAudit(array $row, array $schemas): array
    {
        $target = $row['target'];
        $schema = $schemas[$target->type->value][$target->key] ?? null;

        if ($schema?->isActive && !$this->schema->isValidDocument($schema->jsonLd)) {
            $row['issues'][] = 'schema';
        } elseif ($schema?->isActive === false) {
            $row['issues'][] = 'schema_off';
        }

        $row['schemaState'] = Translator::translate(
            $schema === null ? 'admin.seo_auto' : ($schema->isActive ? 'admin.seo_custom' : 'admin.seo_off')
        );

        return $row;
    }
}
