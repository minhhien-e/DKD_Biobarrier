<?php

class GlobalSearchService implements GlobalSearchServiceInterface
{
    public function __construct(private SearchProviderInterface $provider)
    {
    }

    public function search(string $query, int $limit = 10): array
    {
        $query = trim($query);
        $empty = ['products' => [], 'categories' => [], 'posts' => []];
        if ($query === '' || $limit < 1) {
            return $empty;
        }

        $limit = min($limit, 50);

        return [
            'products' => $this->provider->search('products', ['name', 'slug', 'description'], $query, $limit),
            'categories' => $this->provider->search('categories', ['name', 'slug', 'description'], $query, $limit),
            'posts' => $this->provider->search('news', ['title', 'slug', 'description', 'content'], $query, $limit),
        ];
    }
}
