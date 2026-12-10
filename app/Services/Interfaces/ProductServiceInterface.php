<?php

interface ProductServiceInterface
{
    /** @return Product[] */
    public function getAllProducts(): array;

    /** @return Product[] */
    public function searchCatalog(string $term): array;

    public function getProductById(int $id): Product;

    public function getProductBySlug(string $slug): Product;

    /** @return Product[] */
    public function getProductsByCategoryId(int $categoryId, ?int $limit = null): array;

    /** @return Product[] */
    public function getRelatedProducts(Product $product, int $limit = 3): array;
}
