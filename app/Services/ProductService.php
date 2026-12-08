<?php

class ProductService implements ProductServiceInterface
{
    private ProductRepositoryInterface $productRepository;
    private CategoryRepositoryInterface $categoryRepository;

    public function __construct(
        ProductRepositoryInterface $productRepository,
        CategoryRepositoryInterface $categoryRepository
    ) {
        $this->productRepository = $productRepository;
        $this->categoryRepository = $categoryRepository;
    }

    public function getAllProducts(): array
    {
        return $this->attachCategoryNames($this->productRepository->findAll());
    }

    public function getProductById(int $id): ?Product
    {
        $product = $this->productRepository->findById($id);
        return $product ? $this->attachCategoryNames([$product])[0] : null;
    }

    public function getProductBySlug(string $slug): ?Product
    {
        $product = $this->productRepository->findBySlug($slug);
        return $product ? $this->attachCategoryNames([$product])[0] : null;
    }

    public function getProductsByCategoryId(int $categoryId): array
    {
        return $this->attachCategoryNames($this->productRepository->findByCategoryId($categoryId));
    }

    public function getRelatedProducts(Product $product, int $limit = 3): array
    {
        $related = array_values(array_filter(
            $this->productRepository->findAll(),
            fn(Product $item) => $item->id !== $product->id
        ));

        return $this->attachCategoryNames(array_slice($related, 0, $limit));
    }

    /**
     * @param Product[] $products
     * @return Product[]
     */
    private function attachCategoryNames(array $products): array
    {
        $categoryMap = [];
        foreach ($this->categoryRepository->findAll() as $category) {
            if ($category->id !== null) {
                $categoryMap[$category->id] = $category->name;
            }
        }

        foreach ($products as $product) {
            if ($product->categoryId !== null && isset($categoryMap[$product->categoryId])) {
                $product->categoryName = $categoryMap[$product->categoryId];
            }
        }

        return $products;
    }
}
