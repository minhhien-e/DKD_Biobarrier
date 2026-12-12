<?php

interface CategoryServiceInterface
{
    /** @return Category[] */
    public function getCategoriesWithProducts(int $categoryLimit = 3, int $productLimit = 2, string $language = RequestLanguage::DEFAULT): array;

    public function findCategoryBySlug(string $slug, string $language): ?Category;

    public function getCategoryBySlug(string $slug, string $language = RequestLanguage::DEFAULT): Category;

    public function loadCategoryContents(Category $category): void;

    /** @return Category[] */
    public function getCategoryTree(): array;

    /** @return array<int, Category> Root categories keyed by ID, with their subtrees. */
    public function getRootCategoryTree(): array;

    /** @return list<Category> */
    public function getCategoryPath(?int $categoryId, string $language = RequestLanguage::DEFAULT): array;
}
