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
                FROM products LEFT JOIN categories
                    ON categories.id = products.category_id AND categories.language_code = products.language_code';
    }

    public function searchCatalog(string $term, ?string $language = null): array
    {
        $condition = SqlLike::any(['products.name', 'products.short_description'], accentSensitive: true);
        $pattern = SqlLike::contains($term);
        $params = [$pattern, $pattern];
        if ($language !== null) {
            $condition = '(' . $condition . ') AND products.language_code = ?';
            $params[] = $language;
        }

        return $this->findRows('WHERE ' . $condition, $params);
    }

    public function findByCategoryId(int $categoryId, ?int $limit = null, ?string $language = null): array
    {
        return $this->findProducts('WHERE products.category_id = :value', $categoryId, $limit, $language);
    }

    public function findExcludingId(?int $id, int $limit, ?string $language = null): array
    {
        if ($limit <= 0) {
            return [];
        }

        if ($id === null) {
            return $this->findAll($limit, $language);
        }

        return $this->findProducts('WHERE products.id <> :value', $id, $limit, $language);
    }

    private function findProducts(string $where, int $value, ?int $limit, ?string $language): array
    {
        $params = ['value' => $value];
        if ($language !== null) {
            $where .= ' AND products.language_code = :language';
            $params['language'] = $language;
        }

        return $this->findRows($where, $params, $limit);
    }

    public function findById(int $id): ?Product
    {
        $row = $this->findRow('id', $id);
        return $row === null ? null : $this->hydrate($row);
    }

    public function findBySlug(string $slug, ?string $language = null): ?Product
    {
        $row = $this->findRow('slug', $slug, $language);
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

        $product = new Product(
            id: (int) $row['id'],
            categoryId: $row['category_id'] !== null ? (int) $row['category_id'] : null,
            name: (string) $row['name'],
            description: (string) ($row['description'] ?? ''),
            shortDescription: (string) ($row['short_description'] ?? ''),
            image: $this->resolveUrl($row['image'] ?? ''),
            price: (float) $row['price'],
            slug: (string) $row['slug'],
            badges: array_keys(array_filter(['hot' => (bool) $row['is_hot'], 'new' => (bool) $row['is_new']])),
            gallery: $gallery,
            categoryName: (string) ($row['category_name'] ?? ''),
            sku: (string) ($row['sku'] ?? '')
        );
        $product->languageCode = (string) $row['language_code'];

        return $product;
    }
}
