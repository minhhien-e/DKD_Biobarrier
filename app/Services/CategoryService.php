<?php

class CategoryService implements CategoryServiceInterface
{
    private CategoryRepositoryInterface $categoryRepository;
    private ProductServiceInterface $productService;

    public function __construct(
        CategoryRepositoryInterface $categoryRepository,
        ProductServiceInterface $productService
    ) {
        $this->categoryRepository = $categoryRepository;
        $this->productService = $productService;
    }

    public function getCategoriesWithProducts(int $categoryLimit = 3, int $productLimit = 2): array
    {
        $categories = $this->categoryRepository->findAll($categoryLimit);

        if ($productLimit > 0) {
            foreach ($categories as $category) {
                if ($category->id !== null) {
                    $category->products = $this->productService->getProductsByCategoryId($category->id, $productLimit);
                }
            }
        }

        return $categories;
    }

    public function getCategoryBySlug(string $slug): Category
    {
        $category = $this->categoryRepository->findBySlug($slug);
        if ($category !== null && $category->id !== null) {
            $category->products = $this->productService->getProductsByCategoryId($category->id);
            $category->children = $this->categoryRepository->findChildren($category->id);
        }
        if ($category === null) {
            throw new NotFoundException('Danh mục sản phẩm', $slug);
        }
        return $category;
    }

    public function getCategoryTree(): array
    {
        return Category::buildTree($this->categoryRepository->findAll());
    }

    public function getRootCategoryTree(): array
    {
        return Category::indexRoots($this->getCategoryTree());
    }

    public function getCategoryBreadcrumbs(?int $categoryId): array
    {
        if ($categoryId === null) {
            return [];
        }

        return array_map(
            static fn(Category $category): array => ['name' => $category->name, 'url' => entity_url($category)],
            Category::pathTo($this->categoryRepository->findAll(), $categoryId)
        );
    }
}
