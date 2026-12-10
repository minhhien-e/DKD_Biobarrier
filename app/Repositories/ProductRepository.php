<?php

class ProductRepository extends BasePdoRepository implements ProductRepositoryInterface, AdminProductRepositoryInterface
{
    protected string $table = 'products';

    public function search(string $term, ?array $categoryIds = null): array
    {
        return $this->findTextMatches('name', $term, 'category_id', $categoryIds);
    }

    protected function selectSql(): string
    {
        return 'SELECT products.*, categories.name AS category_name
                FROM products LEFT JOIN categories ON categories.id = products.category_id';
    }

    public function searchCatalog(string $term): array
    {
        $condition = SqlLike::any(['products.name', 'products.short_description'], accentSensitive: true);
        $stmt = $this->pdo->prepare($this->selectSql() . ' WHERE ' . $condition . ' ORDER BY products.id ASC');
        $pattern = SqlLike::contains($term);
        $stmt->execute([$pattern, $pattern]);

        return array_map($this->hydrate(...), $stmt->fetchAll());
    }

    public function findByCategoryId(int $categoryId, ?int $limit = null): array
    {
        return $this->findProducts('WHERE products.category_id = :value', $categoryId, $limit);
    }

    public function findExcludingId(?int $id, int $limit): array
    {
        if ($limit <= 0) {
            return [];
        }

        if ($id === null) {
            return $this->findAll($limit);
        }

        return $this->findProducts('WHERE products.id <> :value', $id, $limit);
    }

    private function findProducts(string $where, int $value, ?int $limit): array
    {
        $sql = $this->selectSql() . ' ' . $where . ' ORDER BY products.id ASC';
        if ($limit !== null && $limit > 0) {
            $sql .= ' LIMIT :limit';
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':value', $value, PDO::PARAM_INT);
        if ($limit !== null && $limit > 0) {
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        }

        $stmt->execute();
        return array_map(fn(array $row) => $this->hydrate($row), $stmt->fetchAll());
    }

    public function findById(int $id): ?Product
    {
        $row = $this->findRow('id', $id);
        return $row === null ? null : $this->hydrate($row);
    }

    public function findBySlug(string $slug): ?Product
    {
        $row = $this->findRow('slug', $slug);
        return $row === null ? null : $this->hydrate($row);
    }

    /** @param array<int, array{id: int, fields: array<string, mixed>}> $items */
    public function batchUpdate(array $items): int
    {
        if ($items === []) {
            return 0;
        }

        return PdoTransaction::run($this->pdo, function () use ($items): int {
            $updated = 0;
            foreach ($items as $item) {
                $fields = $item['fields'];
                if ($fields === []) {
                    continue;
                }
                $this->update((int) $item['id'], $fields);
                $updated++;
            }
            return $updated;
        });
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
            shortDescription: (string) ($row['short_description'] ?? ''),
            image: $this->resolveUrl($row['image'] ?? ''),
            price: (float) $row['price'],
            slug: (string) $row['slug'],
            isNew: (bool) $row['is_new'],
            isHot: (bool) $row['is_hot'],
            gallery: $gallery,
            categoryName: (string) ($row['category_name'] ?? ''),
            sku: (string) ($row['sku'] ?? '')
        );
    }
}
