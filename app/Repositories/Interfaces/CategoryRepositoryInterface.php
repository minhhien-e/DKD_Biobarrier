<?php

interface CategoryRepositoryInterface extends ReadableRepositoryInterface, SluggableRepositoryInterface
{
    /** @return Category[] */
    public function findAll(?int $limit = null, ?string $language = null): array;

    public function findById(int $id): ?Category;

    public function findBySlug(string $slug, ?string $language = null): ?Category;

    /** @return list<Category> */
    public function findTranslations(int $groupId): array;

    /** @return Category[] */
    public function findChildren(int $parentId, ?string $language = null): array;
}
