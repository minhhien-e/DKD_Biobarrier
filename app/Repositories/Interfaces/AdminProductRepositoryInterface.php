<?php

interface AdminProductRepositoryInterface extends ReadableRepositoryInterface, WritableRepositoryInterface
{
    public function findById(int $id): ?Product;

    public function findBySlug(string $slug, ?string $language = null): ?Product;

    /**
     * @param int[]|null $categoryIds
     * @return Product[]
     */
    public function search(string $term, ?array $categoryIds = null): array;

    /** @param int[]|null $categoryIds @return array<int, list<Product>> */
    public function searchGroups(string $term, ?array $categoryIds = null): array;

    /** @param array<int, array{id: int, fields: array<string, mixed>}> $items */
    public function batchUpdate(array $items): int;

    public function updateGroupActive(int $groupId, bool $isActive): bool;

    /** @param array<int, int> $orders Map of [groupId => sortOrder] */
    public function reorderGroups(array $orders): int;

    /** @param int[] $categoryIds */
    public function syncCategories(int $productId, array $categoryIds): void;
}
