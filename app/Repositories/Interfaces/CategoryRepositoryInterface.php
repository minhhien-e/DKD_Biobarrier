<?php

interface CategoryRepositoryInterface extends ReadableRepositoryInterface, SluggableRepositoryInterface
{
    /** @return Category[] */
    public function findAll(?int $limit = null): array;

    public function findById(int $id): ?Category;

    public function findBySlug(string $slug): ?Category;

    /** @return Category[] */
    public function findChildren(int $parentId): array;
}
