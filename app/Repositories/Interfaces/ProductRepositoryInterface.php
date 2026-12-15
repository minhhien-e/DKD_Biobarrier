<?php

interface ProductRepositoryInterface extends ReadableRepositoryInterface, SluggableRepositoryInterface
{
    /** @return Product[] */
    public function findAll(?int $limit = null, ?string $language = null): array;

    public function findById(int $id): ?Product;

    public function findBySlug(string $slug, ?string $language = null): ?Product;

    public function findByGroupAndLanguage(int $groupId, string $language): ?Product;

    /** @return list<Product> */
    public function findTranslations(int $groupId): array;

    /** @return Product[] */
    public function searchCatalog(string $term, ?string $language = null): array;

    /** @return Product[] */
    public function findByCategoryId(int $categoryId, ?int $limit = null, ?string $language = null): array;

    /**
     * @param int[] $categoryIds
     * @return Product[]
     */
    public function findByCategoryIds(array $categoryIds, ?int $limit = null, ?string $language = null): array;

    /** @return Product[] */
    public function findExcludingId(?int $id, int $limit, ?string $language = null): array;
}
