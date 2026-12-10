<?php

interface GlobalSearchServiceInterface
{
    /** @return array{products: array<int, array<string, mixed>>, categories: array<int, array<string, mixed>>, posts: array<int, array<string, mixed>>} */
    public function search(string $query, int $limit = 10): array;
}
