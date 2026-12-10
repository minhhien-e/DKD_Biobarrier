<?php

class ProductService implements ProductServiceInterface
{
    public function __construct(private ProductRepositoryInterface $productRepository)
    {
    }

    public function getAllProducts(): array
    {
        return $this->productRepository->findAll();
    }

    public function getProductById(int $id): Product
    {
        $product = $this->productRepository->findById($id);
        if ($product === null) {
            throw new NotFoundException('Sản phẩm', $id);
        }
        return $product;
    }

    public function getProductBySlug(string $slug): Product
    {
        $product = $this->productRepository->findBySlug($slug);
        if ($product === null) {
            throw new NotFoundException('Sản phẩm', $slug);
        }
        return $product;
    }

    public function getProductsByCategoryId(int $categoryId, ?int $limit = null): array
    {
        return $this->productRepository->findByCategoryId($categoryId, $limit);
    }

    public function getRelatedProducts(Product $product, int $limit = 3): array
    {
        if ($limit >= 0) {
            return $this->productRepository->findExcludingId($product->id, $limit);
        }

        // Preserve array_slice behavior for callers that pass a negative limit.
        $related = array_filter(
            $this->productRepository->findAll(),
            fn(Product $item) => $item->id !== $product->id
        );
        return array_slice($related, 0, $limit);
    }
}
