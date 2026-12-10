<?php

class AdminBatchDeleteService
{
    public function __construct(
        private PDO $pdo,
        private AdminProductRepositoryInterface $productRepository,
        private AdminCategoryRepositoryInterface $categoryRepository,
        private AdminNewsRepositoryInterface $newsRepository,
        private AdminReviewRepositoryInterface $reviewRepository,
        private AdminLeadRepositoryInterface $leadRepository
    ) {
    }

    /** @param array<int, mixed> $rawIds */
    public function delete(string $entity, array $rawIds): int
    {
        $ids = array_values(array_unique(array_filter(
            array_map('intval', $rawIds),
            static fn(int $id): bool => $id > 0
        )));

        if ($ids === []) {
            return 0;
        }

        [$repository, $seoType] = match ($entity) {
            'products' => [$this->productRepository, SeoSchemaType::Product],
            'categories' => [$this->categoryRepository, SeoSchemaType::Category],
            'news' => [$this->newsRepository, SeoSchemaType::News],
            'reviews' => [$this->reviewRepository, null],
            'leads' => [$this->leadRepository, null],
            default => [null, null],
        };

        if ($repository === null) {
            return 0;
        }

        $this->pdo->beginTransaction();
        try {
            $deleted = $repository->deleteMany($ids);

            if ($seoType !== null && $deleted > 0) {
                $this->cleanupSeoRecords($seoType, $ids);
            }

            $this->pdo->commit();
            return $deleted;
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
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
