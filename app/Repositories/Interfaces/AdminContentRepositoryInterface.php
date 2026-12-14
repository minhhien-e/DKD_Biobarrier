<?php

interface AdminContentRepositoryInterface
{
    /** @param array<string, string> $labels */
    public function findAllRaw(string $searchTerm = '', array $labels = [], string $language = RequestLanguage::DEFAULT): array;

    public function findRawByKey(string $key, string $language = RequestLanguage::DEFAULT): ?array;

    public function toggleVisibility(string $key, string $language = RequestLanguage::DEFAULT): bool;

    public function upsert(string $key, array $data, string $language = RequestLanguage::DEFAULT): bool;
}
