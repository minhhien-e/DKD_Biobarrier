<?php

class CategoryRepository extends BaseTreePdoRepository implements CategoryRepositoryInterface, AdminCategoryRepositoryInterface
{
    protected string $table = 'categories';

    public function search(string $term, ?array $ids = null): array
    {
        return $this->findTextMatches('name', $term, 'id', $ids);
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

    public function findChildren(int $parentId): array
    {
        $statement = $this->pdo->prepare('SELECT * FROM categories WHERE parent_id = :parent_id ORDER BY id');
        $statement->execute(['parent_id' => $parentId]);

        return array_map($this->hydrate(...), $statement->fetchAll());
    }

    protected function hydrate(array $row): Category
    {
        return new Category(
            id: (int) $row['id'],
            name: (string) $row['name'],
            description: (string) ($row['description'] ?? ''),
            image: $this->resolveUrl($row['image'] ?? ''),
            slug: (string) $row['slug'],
            parentId: isset($row['parent_id']) ? (int) $row['parent_id'] : null
        );
    }
}
