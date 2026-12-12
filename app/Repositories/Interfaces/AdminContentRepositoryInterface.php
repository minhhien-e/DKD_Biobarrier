<?php

interface AdminContentRepositoryInterface
{
    /** @param array<string, string> $labels */
    public function findAllRaw(string $searchTerm = '', array $labels = []): array;

    public function findRawByKey(string $key): ?array;

    public function toggleVisibility(string $key): bool;

    public function upsert(string $key, array $data, string $language = RequestLanguage::DEFAULT): bool;
}
