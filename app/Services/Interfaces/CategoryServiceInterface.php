<?php

interface CategoryServiceInterface
{
    /** @return Category[] */
    public function getCategoriesWithProducts(int $categoryLimit = 3, int $productLimit = 2): array;

    public function getCategoryBySlug(string $slug): Category;

    /** @return Category[] */
    public function getCategoryTree(): array;

    /** @return array<int, Category> Root categories keyed by ID, with their subtrees. */
    public function getRootCategoryTree(): array;

    /** @return array<array{name: string, url: string}> */
    public function getCategoryBreadcrumbs(?int $categoryId): array;
}
