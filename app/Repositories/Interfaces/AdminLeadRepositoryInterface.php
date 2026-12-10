<?php

interface AdminLeadRepositoryInterface
{
    public function findAll(string $searchTerm = ''): array;

    public function updateStatus(int $id, string $status): bool;

    public function delete(int $id): bool;

    /** @param int[] $ids */
    public function deleteMany(array $ids): int;
}
