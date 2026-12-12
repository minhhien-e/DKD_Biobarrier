<?php

interface AdminNewsRepositoryInterface extends ReadableRepositoryInterface, WritableRepositoryInterface
{
    public function findById(int $id): ?News;

    public function findBySlug(string $slug, ?string $language = null): ?News;

    /**
     * @param int[]|null $categoryIds
     * @return News[]
     */
    public function search(string $term, ?array $categoryIds = null): array;
}
