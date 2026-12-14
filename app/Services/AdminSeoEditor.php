<?php

class AdminSeoEditor
{
    public function __construct(
        private PDO $pdo,
        private SeoMetaServiceInterface $metadata,
        private SeoSchemaService $schema,
        private ProductRepositoryInterface $products,
        private CategoryRepositoryInterface $categories,
        private NewsRepositoryInterface $news,
        private NewsCategoryRepository $newsCategories
    ) {
    }

    /** @return array{0: ?BaseEntity, 1: ?string} */
    public function resolveEntity(?SeoSchemaType $type, int $id): array
    {
        return match ($type) {
            SeoSchemaType::Product => [$this->products->findById($id), 'products'],
            SeoSchemaType::Category => [$this->categories->findById($id), 'categories'],
            SeoSchemaType::NewsCategory => [$this->newsCategories->findById($id), 'news-categories'],
            SeoSchemaType::News => [$this->news->findById($id), 'news'],
            default => [null, null],
        };
    }

    public function viewData(SeoSchemaType $type, string $key, ?BaseEntity $entity = null): array
    {
        $target = $type === SeoSchemaType::Page ? SeoTarget::page($key) : SeoTarget::entity($entity);
        $meta = $this->metadata->findForTarget($type, $key, $target?->legacyKey(), $entity);
        $draft = $_SESSION['_seo_metadata_draft'] ?? null;
        if (($draft['type'] ?? null) === $type->value && ($draft['key'] ?? null) === $key) {
            unset($_SESSION['_seo_metadata_draft']);
        } else {
            $draft = null;
        }
        $schemaDraft = $_SESSION['_seo_schema_draft'] ?? null;
        if (($schemaDraft['type'] ?? null) === $type->value && ($schemaDraft['key'] ?? null) === $key) {
            unset($_SESSION['_seo_schema_draft']);
        } else {
            $schemaDraft = null;
        }
        $defaults = $target?->defaults() ?? SeoMetaResolver::buildDefaults($key, $entity);
        $template = $this->schema->build($type, $entity, $key);
        $suggested = $entity === null ? null : $this->metadata->buildDefaults($type, $entity);

        return [
            'schemaEntry' => $this->schema->findForTarget($type, $key),
            'metadataEntry' => $meta,
            'jsonLdDefaults' => $template,
            'seoTarget' => $target,
            'seoContext' => SeoAdminQuery::context($_GET['seo_context'] ?? ''),
            'seoDefaults' => SeoMetaResolver::resolve($defaults, null),
            'seoEffective' => SeoMetaResolver::resolve($defaults, $meta, $entity),
            'seoSuggestions' => [
                'title' => $suggested?->title ?? ($template['name'] ?? $defaults['pageTitle']),
                'description' => $suggested?->description ?? ($template['description'] ?? $defaults['metaDescription']),
                'og_image' => $suggested?->ogImage ?? ($template['primaryImageOfPage']['url'] ?? $defaults['ogImage']),
            ],
            'seoMetaDraft' => $draft,
            'seoSchemaDraft' => $schemaDraft['value'] ?? null,
        ];
    }

    public function findTarget(string $type, string $key): ?SeoTarget
    {
        $schemaType = SeoSchemaType::tryFrom($type);
        if ($schemaType === SeoSchemaType::Page) {
            return SeoTarget::page($key);
        }
        $id = filter_var($key, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($schemaType === null || $id === false) {
            return null;
        }
        [$entity] = $this->resolveEntity($schemaType, $id);
        return $entity === null ? null : SeoTarget::entity($entity);
    }

    /** @param callable(): int $create */
    public function createWithDefaults(SeoSchemaType $type, callable $create): int
    {
        return PdoTransaction::run($this->pdo, function () use ($type, $create): int {
            $id = $create();
            [$entity] = $this->resolveEntity($type, $id);
            if ($entity === null || !$this->metadata->generateDefaultsForEntity($type, $entity)) {
                throw new RuntimeException('Không thể khởi tạo metadata cho nội dung mới.');
            }
            return $id;
        });
    }
}
