<?php

interface AdminNewsRepositoryInterface extends ReadableRepositoryInterface, WritableRepositoryInterface
{
    public function findById(int $id): ?News;

    /**
     * @param int[]|null $categoryIds
     * @return News[]
     */
    public function search(string $term, ?array $categoryIds = null): array;
}
