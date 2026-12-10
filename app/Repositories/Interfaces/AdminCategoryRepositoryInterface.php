<?php

interface AdminCategoryRepositoryInterface extends ReadableRepositoryInterface, WritableRepositoryInterface
{
    public function findById(int $id): ?Category;

    /**
     * @param int[]|null $ids
     * @return Category[]
     */
    public function search(string $term, ?array $ids = null): array;
}
