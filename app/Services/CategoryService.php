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

        $allCategories = $this->categoryRepository->findAll(language: $category->languageCode);
        $tree = Category::buildTree($allCategories);
        $node = $this->findNodeInTree($tree, $category->id);

        $category->children = $node !== null ? $node->children : $this->categoryRepository->findChildren($category->id, $category->languageCode);
        $subtreeIds = $node !== null ? $node->getSubtreeIds() : [$category->id];

        $category->products = $this->productService->getProductsByCategoryIds($subtreeIds, language: $category->languageCode);
    }

    /** @param Category[] $nodes */
    private function findNodeInTree(array $nodes, int $id): ?Category
    {
        foreach ($nodes as $node) {
            if ($node->id === $id) {
                return $node;
            }
            $found = $this->findNodeInTree($node->children, $id);
            if ($found !== null) {
                return $found;
            }
        }
        return null;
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
