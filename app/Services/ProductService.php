<?php

class ProductService implements ProductServiceInterface
{
    public function __construct(private ProductRepositoryInterface $productRepository)
    {
    }

    public function getAllProducts(string $language = RequestLanguage::DEFAULT): array
    {
        return $this->onlyActive($this->productRepository->findAll(language: $language));
    }

    public function searchCatalog(string $term, string $language = RequestLanguage::DEFAULT): array
    {
        return $term === ''
            ? $this->getAllProducts($language)
            : $this->onlyActive($this->productRepository->searchCatalog($term, $language));
    }

    public function getProductById(int $id): Product
    {
        $product = $this->productRepository->findById($id);
        if ($product === null || !$product->group->isActive) {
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
        $product = $this->productRepository->findBySlug($slug, $language);
        return ($product !== null && $product->group->isActive) ? $product : null;
    }

    public function findProductByGroup(int $groupId, string $language): ?Product
    {
        $product = $this->productRepository->findByGroupAndLanguage($groupId, $language);
        return ($product !== null && $product->group->isActive) ? $product : null;
    }

    public function getProductsByCategoryId(int $categoryId, ?int $limit = null, string $language = RequestLanguage::DEFAULT): array
    {
        return $this->getProductsByCategoryIds([$categoryId], $limit, $language);
    }

    public function getProductsByCategoryIds(array $categoryIds, ?int $limit = null, string $language = RequestLanguage::DEFAULT): array
    {
        $products = $this->onlyActive($this->productRepository->findByCategoryIds($categoryIds, null, $language));
        return ($limit !== null && $limit > 0) ? array_slice($products, 0, $limit) : $products;
    }

    public function getRelatedProducts(Product $product, int $limit = 3): array
    {
        $related = $this->onlyActive($this->productRepository->findAll(language: $product->languageCode));
        $related = array_values(array_filter(
            $related,
            static fn(Product $item): bool => $item->id !== $product->id && $item->groupId !== $product->groupId
        ));

        return $limit >= 0 ? array_slice($related, 0, $limit) : array_slice($related, 0, $limit);
    }

    /**
     * @param Product[] $products
     * @return Product[]
     */
    private function onlyActive(array $products): array
    {
        return array_values(array_filter(
            $products,
            static fn(Product $product): bool => $product->group->isActive
        ));
    }
}
