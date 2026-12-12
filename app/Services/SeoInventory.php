<?php

class SeoInventory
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
            $row['schemaState'] = Translator::translate(
                $schema === null ? 'admin.seo_auto' : ($schema->isActive ? 'admin.seo_custom' : 'admin.seo_off')
            );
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
                'metadataState' => Translator::translate($meta === null || $meta->isGenerated ? 'admin.seo_auto' : 'admin.seo_custom'),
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
