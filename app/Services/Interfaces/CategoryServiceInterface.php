<?php

interface CategoryServiceInterface
{
    /** @return Category[] */
    public function getCategoriesWithProducts(int $categoryLimit = 3, int $productLimit = 2): array;

    public function getCategoryBySlug(string $slug): ?Category;
}
