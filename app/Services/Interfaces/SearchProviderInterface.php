<?php

interface SearchProviderInterface
{
    /** @return array<int, array<string, mixed>> */
    public function search(string $table, array $columns, string $term, int $limit): array;
}
