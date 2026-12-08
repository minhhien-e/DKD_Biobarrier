<?php

class CategoryRepository extends BasePdoRepository implements CategoryRepositoryInterface, WritableRepositoryInterface
{
    protected string $table = 'categories';

    protected function hydrate(array $row): Category
    {
        return new Category(
            id: (int) $row['id'],
            name: (string) $row['name'],
            description: (string) ($row['description'] ?? ''),
            image: $this->resolveUrl($row['image'] ?? ''),
            slug: (string) $row['slug']
        );
    }
}
