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

        return PdoTransaction::run($this->pdo, function () use ($entity, $ids): int {
            return match ($entity) {
                'categories' => $this->deleteCategoryGroups($ids),
                'products' => $this->deleteProductGroups($ids),
                'news_categories' => $this->deleteGroupedEntity('news_categories', 'news_category_groups', $this->newsCategoryRepository, SeoSchemaType::NewsCategory, $ids),
                'news' => $this->deleteFlatEntity($this->newsRepository, SeoSchemaType::News, $ids),
                'reviews' => $this->deleteFlatEntity($this->reviewRepository, null, $ids),
                'leads' => $this->deleteFlatEntity($this->leadRepository, null, $ids),
                default => 0,
            };
        });
    }

    /**
     * Xóa cả nhóm danh mục (mọi bản dịch) + toàn bộ nhóm sản phẩm thuộc các danh mục đó.
     *
     * @param int[] $categoryIds
     */
    private function deleteCategoryGroups(array $categoryIds): int
    {
        $groupIds = $this->fetchColumnIds('categories', 'group_id', 'id', $categoryIds);
        $allCategoryIds = $groupIds !== []
            ? $this->fetchColumnIds('categories', 'id', 'group_id', $groupIds)
            : $categoryIds;

        if ($allCategoryIds === []) {
            return 0;
        }

        // Gỡ liên kết các nhóm danh mục bị xóa khỏi product_group_categories;
        // chỉ xóa nhóm sản phẩm nếu không còn thuộc bất kỳ nhóm danh mục nào khác.
        $linkedGroupIds = $groupIds !== []
            ? $this->fetchColumnIds('product_group_categories', 'product_group_id', 'category_group_id', $groupIds)
            : [];

        if ($linkedGroupIds !== []) {
            $catGroupPlaceholders = implode(', ', array_fill(0, count($groupIds), '?'));
            $this->pdo
                ->prepare("DELETE FROM `product_group_categories` WHERE `category_group_id` IN ({$catGroupPlaceholders})")
                ->execute(array_values($groupIds));

            $pgPlaceholders = implode(', ', array_fill(0, count($linkedGroupIds), '?'));
            $stmt = $this->pdo->prepare("SELECT DISTINCT `product_group_id` FROM `product_group_categories` WHERE `product_group_id` IN ({$pgPlaceholders})");
            $stmt->execute(array_values($linkedGroupIds));
            $stillLinked = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));

            $orphanGroupIds = array_values(array_diff($linkedGroupIds, $stillLinked));
            if ($orphanGroupIds !== []) {
                $orphanProductIds = $this->fetchColumnIds('products', 'id', 'group_id', $orphanGroupIds);
                if ($orphanProductIds !== []) {
                    $this->deleteProductGroups($orphanProductIds);
                }
            }
        }

        $deleted = $this->categoryRepository->deleteMany($allCategoryIds);
        $this->cleanupSeoRecords(SeoSchemaType::Category, $allCategoryIds);
        if ($groupIds !== []) {
            $this->deleteByIds('category_groups', $groupIds);
        }

        return $groupIds !== [] ? count($groupIds) : $deleted;
    }

    /**
     * Xóa cả nhóm sản phẩm (mọi bản dịch VI/EN/JA...) + dọn SEO + xóa product_groups.
     *
     * @param int[] $productIds
     */
    private function deleteProductGroups(array $productIds): int
    {
        $groupIds = $this->fetchColumnIds('products', 'group_id', 'id', $productIds);
        $allProductIds = $groupIds !== []
            ? $this->fetchColumnIds('products', 'id', 'group_id', $groupIds)
            : $productIds;

        if ($allProductIds === []) {
            return 0;
        }

        $deleted = $this->productRepository->deleteMany($allProductIds);
        $this->cleanupSeoRecords(SeoSchemaType::Product, $allProductIds);
        if ($groupIds !== []) {
            $this->deleteByIds('product_groups', $groupIds);
        }

        return $groupIds !== [] ? count($groupIds) : $deleted;
    }

    /** @param int[] $ids */
    private function deleteGroupedEntity(
        string $table,
        string $groupTable,
        WritableRepositoryInterface $repository,
        ?SeoSchemaType $seoType,
        array $ids
    ): int {
        $groupIds = $this->fetchColumnIds($table, 'group_id', 'id', $ids);
        $allIds = $groupIds !== []
            ? $this->fetchColumnIds($table, 'id', 'group_id', $groupIds)
            : $ids;

        if ($allIds === []) {
            return 0;
        }

        $deleted = $repository->deleteMany($allIds);
        if ($seoType !== null && $deleted > 0) {
            $this->cleanupSeoRecords($seoType, $allIds);
        }
        if ($groupIds !== []) {
            $this->deleteByIds($groupTable, $groupIds);
        }

        return $groupIds !== [] ? count($groupIds) : $deleted;
    }

    /** @param int[] $ids */
    private function deleteFlatEntity(WritableRepositoryInterface|AdminLeadRepositoryInterface $repository, ?SeoSchemaType $seoType, array $ids): int
    {
        $deleted = $repository->deleteMany($ids);
        if ($seoType !== null && $deleted > 0) {
            $this->cleanupSeoRecords($seoType, $ids);
        }

        return $deleted;
    }

    /**
     * @param int[] $values
     * @return int[]
     */
    private function fetchColumnIds(string $table, string $selectCol, string $whereCol, array $values): array
    {
        if ($values === []) {
            return [];
        }

        $placeholders = implode(', ', array_fill(0, count($values), '?'));
        $stmt = $this->pdo->prepare("SELECT DISTINCT `{$selectCol}` FROM `{$table}` WHERE `{$whereCol}` IN ({$placeholders})");
        $stmt->execute(array_values($values));

        return array_values(array_unique(array_filter(array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN)), static fn(int $v): bool => $v > 0)));
    }

    /** @param int[] $ids */
    private function deleteByIds(string $table, array $ids): void
    {
        if ($ids === []) {
            return;
        }

        $placeholders = implode(', ', array_fill(0, count($ids), '?'));
        $this->pdo
            ->prepare("DELETE FROM `{$table}` WHERE `id` IN ({$placeholders})")
            ->execute(array_values($ids));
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
