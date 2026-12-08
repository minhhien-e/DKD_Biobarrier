<?php

class ProductRepository extends BasePdoRepository implements ProductRepositoryInterface, WritableRepositoryInterface
{
    protected string $table = 'products';

    public function findByCategoryId(int $categoryId): array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM `{$this->table}` WHERE category_id = :category_id ORDER BY id ASC");
        $stmt->execute([':category_id' => $categoryId]);

        return array_map(fn(array $row) => $this->hydrate($row), $stmt->fetchAll());
    }

    protected function hydrate(array $row): Product
    {
        $rawGallery = json_decode((string) ($row['gallery'] ?? '[]'), true);
        $gallery = is_array($rawGallery)
            ? array_map(fn(string $img) => $this->resolveUrl($img), $rawGallery)
            : [];

        return new Product(
            id: (int) $row['id'],
            categoryId: $row['category_id'] !== null ? (int) $row['category_id'] : null,
            name: (string) $row['name'],
            description: (string) ($row['description'] ?? ''),
            image: $this->resolveUrl($row['image'] ?? ''),
            price: (float) $row['price'],
            slug: (string) $row['slug'],
            isNew: (bool) $row['is_new'],
            isHot: (bool) $row['is_hot'],
            gallery: $gallery
        );
    }
}
