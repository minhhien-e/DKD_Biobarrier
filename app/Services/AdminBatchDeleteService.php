<?php

class AdminBatchDeleteService
{
    public function __construct(
        private PDO $pdo,
        private AdminProductRepositoryInterface $productRepository,
        private AdminCategoryRepositoryInterface $categoryRepository,
        private AdminNewsRepositoryInterface $newsRepository,
        private AdminReviewRepositoryInterface $reviewRepository,
        private AdminLeadRepositoryInterface $leadRepository,
        private NewsCategoryRepository $newsCategoryRepository
    ) {
    }

    /** @param array<int, mixed> $rawIds */
    public function delete(string $entity, array $rawIds): int
    {
        $ids = array_values(array_unique(array_filter(array_map(
            static fn(mixed $id): int|false => filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]),
            $rawIds
        ))));

        if ($ids === []) {
            return 0;
        }

        [$repository, $seoType] = match ($entity) {
            'products' => [$this->productRepository, SeoSchemaType::Product],
            'categories' => [$this->categoryRepository, SeoSchemaType::Category],
            'news' => [$this->newsRepository, SeoSchemaType::News],
            'news_categories' => [$this->newsCategoryRepository, SeoSchemaType::NewsCategory],
            'reviews' => [$this->reviewRepository, null],
            'leads' => [$this->leadRepository, null],
            default => [null, null],
        };

        if ($repository === null) {
            return 0;
        }

        return PdoTransaction::run($this->pdo, function () use ($repository, $seoType, $ids): int {
            $deleted = $repository->deleteMany($ids);

            if ($seoType !== null && $deleted > 0) {
                $this->cleanupSeoRecords($seoType, $ids);
            }

            return $deleted;
        });
    }

    /** @param int[] $ids */
    private function cleanupSeoRecords(SeoSchemaType $type, array $ids): void
    {
        $keys = array_map('strval', $ids);
        $placeholders = implode(', ', array_fill(0, count($keys), '?'));
        $params = array_merge([$type->value], $keys);

        $this->pdo
            ->prepare("DELETE FROM `seo_metas` WHERE `type` = ? AND `target_key` IN ({$placeholders})")
            ->execute($params);

        $this->pdo
            ->prepare("DELETE FROM `seo_schema` WHERE `type` = ? AND `target_key` IN ({$placeholders})")
            ->execute($params);
    }
}
