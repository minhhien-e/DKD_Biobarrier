<?php

interface AdminContentRepositoryInterface
{
    public function findAllRaw(): array;

    public function findRawByKey(string $key): ?array;

    public function toggleVisibility(string $key): bool;

    public function upsert(string $key, array $data): bool;
}
