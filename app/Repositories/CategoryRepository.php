<?php

class CategoryRepository extends BasePdoRepository implements CategoryRepositoryInterface, AdminCategoryRepositoryInterface
{
    protected string $table = 'categories';

    public function search(string $term): array
    {
        return $this->findTextMatches('name', $term);
    }

    public function findById(int $id): ?Category
    {
        $row = $this->findRow('id', $id);
        return $row === null ? null : $this->hydrate($row);
    }

    public function findBySlug(string $slug): ?Category
    {
        $row = $this->findRow('slug', $slug);
        return $row === null ? null : $this->hydrate($row);
    }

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
