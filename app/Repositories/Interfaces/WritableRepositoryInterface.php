<?php

interface WritableRepositoryInterface
{
    /** @param array<string, mixed> $data */
    public function create(array $data): int;

    /** @param array<string, mixed> $data */
    public function update(int $id, array $data): bool;

    public function delete(int $id): bool;

    /** @param int[] $ids */
    public function deleteMany(array $ids): int;
}
