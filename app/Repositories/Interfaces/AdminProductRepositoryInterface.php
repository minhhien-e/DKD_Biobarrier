<?php

interface AdminProductRepositoryInterface extends ReadableRepositoryInterface, WritableRepositoryInterface
{
    public function findById(int $id): ?Product;

    public function findBySlug(string $slug): ?Product;

    /** @return Product[] */
    public function search(string $term): array;

    /** @param array<int, array{id: int, fields: array<string, mixed>}> $items */
    public function batchUpdate(array $items): int;
}
