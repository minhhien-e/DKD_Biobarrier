<?php

interface ProductServiceInterface
{
    /** @return Product[] */
    public function getAllProducts(string $language = RequestLanguage::DEFAULT): array;

    /** @return Product[] */
    public function searchCatalog(string $term, string $language = RequestLanguage::DEFAULT): array;

    public function getProductById(int $id): Product;

    public function getProductBySlug(string $slug, string $language = RequestLanguage::DEFAULT): Product;

    public function findProductBySlug(string $slug, string $language): ?Product;

    public function findProductByGroup(int $groupId, string $language): ?Product;

    /** @return Product[] */
    public function getProductsByCategoryId(int $categoryId, ?int $limit = null, string $language = RequestLanguage::DEFAULT): array;

    /**
     * @param int[] $categoryIds
     * @return Product[]
     */
    public function getProductsByCategoryIds(array $categoryIds, ?int $limit = null, string $language = RequestLanguage::DEFAULT): array;

    /** @return Product[] */
    public function getRelatedProducts(Product $product, int $limit = 3): array;
}
