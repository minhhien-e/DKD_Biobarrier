<?php

interface AdminCategoryRepositoryInterface extends ReadableRepositoryInterface, WritableRepositoryInterface
{
    public function findById(int $id): ?Category;

    /** @return Category[] */
    public function search(string $term): array;
}
