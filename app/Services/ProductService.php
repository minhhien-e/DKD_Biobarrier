<?php

class ProductService implements ProductServiceInterface
{
    public function __construct(private ProductRepositoryInterface $productRepository)
    {
    }

    public function getAllProducts(string $language = RequestLanguage::DEFAULT): array
    {
        return $this->productRepository->findAll(language: $language);
    }

    public function searchCatalog(string $term, string $language = RequestLanguage::DEFAULT): array
    {
        return $term === '' ? $this->getAllProducts($language) : $this->productRepository->searchCatalog($term, $language);
    }

    public function getProductById(int $id): Product
    {
        $product = $this->productRepository->findById($id);
        if ($product === null) {
            throw new NotFoundException(Translator::translate('admin.products'), $id);
        }
        return $product;
    }

    public function getProductBySlug(string $slug, string $language = RequestLanguage::DEFAULT): Product
    {
        $product = $this->findProductBySlug($slug, $language);
        if ($product === null) {
            throw new NotFoundException(Translator::translate('admin.products'), $slug);
        }
        return $product;
    }

    public function findProductBySlug(string $slug, string $language): ?Product
    {
        return $this->productRepository->findBySlug($slug, $language);
    }

    public function findProductByGroup(int $groupId, string $language): ?Product
    {
        return $this->productRepository->findByGroupAndLanguage($groupId, $language);
    }

    public function getProductsByCategoryId(int $categoryId, ?int $limit = null, string $language = RequestLanguage::DEFAULT): array
    {
        return $this->productRepository->findByCategoryId($categoryId, $limit, $language);
    }

    public function getRelatedProducts(Product $product, int $limit = 3): array
    {
        if ($limit >= 0) {
            return $this->productRepository->findExcludingId($product->id, $limit, $product->languageCode);
        }

        $related = array_filter(
            $this->productRepository->findAll(language: $product->languageCode),
            fn(Product $item) => $item->id !== $product->id
        );
        return array_slice($related, 0, $limit);
    }
}
