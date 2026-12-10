<?php

interface ProductRepositoryInterface extends ReadableRepositoryInterface, SluggableRepositoryInterface
{
    /** @return Product[] */
    public function findAll(?int $limit = null): array;

    public function findById(int $id): ?Product;

    public function findBySlug(string $slug): ?Product;

    /** @return Product[] */
    public function searchCatalog(string $term): array;

    /** @return Product[] */
    public function findByCategoryId(int $categoryId, ?int $limit = null): array;

    /** @return Product[] */
    public function findExcludingId(?int $id, int $limit): array;
}
