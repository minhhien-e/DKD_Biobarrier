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

    public function getCategoriesWithProducts(int $categoryLimit = 3, int $productLimit = 2, string $language = RequestLanguage::DEFAULT): array
    {
        $categories = $this->categoryRepository->findAll($categoryLimit, $language);

        if ($productLimit > 0) {
            foreach ($categories as $category) {
                if ($category->id !== null) {
                    $category->products = $this->productService->getProductsByCategoryId($category->id, $productLimit, $language);
                }
            }
        }

        return $categories;
    }

    public function findCategoryBySlug(string $slug, string $language): ?Category
    {
        return $this->categoryRepository->findBySlug($slug, $language);
    }

    public function getCategoryBySlug(string $slug, string $language = RequestLanguage::DEFAULT): Category
    {
        $category = $this->findCategoryBySlug($slug, $language);
        if ($category === null) {
            throw new NotFoundException(Translator::translate('admin.categories'), $slug);
        }
        $this->loadCategoryContents($category);
        return $category;
    }

    public function loadCategoryContents(Category $category): void
    {
        if ($category->id === null) {
            return;
        }

        $category->products = $this->productService->getProductsByCategoryId($category->id, language: $category->languageCode);
        $category->children = $this->categoryRepository->findChildren($category->id, $category->languageCode);
    }

    public function getCategoryTree(): array
    {
        return Category::buildTree($this->categoryRepository->findAll());
    }

    public function getRootCategoryTree(): array
    {
        return Category::indexRoots($this->getCategoryTree());
    }

    public function getCategoryPath(?int $categoryId, string $language = RequestLanguage::DEFAULT): array
    {
        if ($categoryId === null) {
            return [];
        }

        return Category::pathTo($this->categoryRepository->findAll(language: $language), $categoryId);
    }
}
