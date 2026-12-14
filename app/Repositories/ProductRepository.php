<?php

class ProductRepository extends BasePdoRepository implements ProductRepositoryInterface, AdminProductRepositoryInterface
{
    use GroupedContentRepository;

    protected string $table = 'products';
    protected string $groupTable = 'product_groups';

    public function search(string $term, ?array $categoryIds = null): array
    {
        return $this->findTextMatches('name', $term, 'category_id', $categoryIds);
    }

    public function searchGroups(string $term, ?array $categoryIds = null): array
    {
        if ($categoryIds === []) {
            return [];
        }

        $conditions = ['matched.group_id = products.group_id'];
        $params = [];
        if ($term !== '') {
            $conditions[] = SqlLike::match('matched.name');
            $params[] = SqlLike::contains($term);
        }
        if ($categoryIds !== null) {
            $placeholders = implode(', ', array_fill(0, count($categoryIds), '?'));
            $conditions[] = "matched.category_id IN ({$placeholders})";
            array_push($params, ...$categoryIds);
        }
        $where = count($conditions) === 1 ? '' : 'WHERE EXISTS (SELECT 1 FROM products matched WHERE '
            . implode(' AND ', $conditions) . ')';

        $groups = [];
        foreach ($this->findRows($where, $params) as $product) {
            $groups[$product->groupId][] = $product;
        }
        return $groups;
    }

    protected function selectSql(): string
    {
        return 'SELECT products.*, product_groups.sku, product_groups.price, product_groups.is_active, categories.name AS category_name
                FROM products JOIN product_groups ON product_groups.id = products.group_id
                LEFT JOIN categories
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

    public function findByGroupAndLanguage(int $groupId, string $language): ?Product
    {
        $row = $this->findRow('group_id', $groupId, $language);
        return $row === null ? null : $this->hydrate($row);
    }

    protected function takeGroupData(array &$data): array
    {
        $shared = array_intersect_key($data, ['sku' => true, 'price' => true, 'is_active' => true]);
        $data = array_diff_key($data, $shared);

        return $shared;
    }

    public function updateGroupActive(int $groupId, bool $isActive): bool
    {
        $stmt = $this->pdo->prepare('UPDATE `product_groups` SET `is_active` = :is_active WHERE `id` = :id');
        return $stmt->execute([
            ':is_active' => $isActive ? 1 : 0,
            ':id' => $groupId,
        ]);
    }

    public function update(int $id, array $data): bool
    {
        $shared = $this->takeGroupData($data);
        if ($shared === []) {
            return $data === [] || parent::update($id, $data);
        }

        $assignments = [
            ...array_map(static fn(string $key): string => "g.`{$key}` = :{$key}", array_keys($shared)),
            ...array_map(static fn(string $key): string => "p.`{$key}` = :{$key}", array_keys($data)),
        ];
        $fields = implode(', ', $assignments);
        $statement = $this->pdo->prepare("UPDATE products p JOIN product_groups g ON g.id = p.group_id
            SET {$fields} WHERE p.id = :product_id");

        return $statement->execute($shared + $data + ['product_id' => $id]);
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

        $rawTags = json_decode((string) ($row['tags'] ?? '[]'), true);
        $tags = is_array($rawTags) ? array_values($rawTags) : [];

        $product = new Product(
            id: (int) $row['id'],
            categoryId: $row['category_id'] !== null ? (int) $row['category_id'] : null,
            name: (string) $row['name'],
            description: (string) ($row['description'] ?? ''),
            shortDescription: (string) ($row['short_description'] ?? ''),
            image: $this->resolveUrl($row['image'] ?? ''),
            slug: (string) $row['slug'],
            badges: $tags,
            gallery: $gallery,
            categoryName: (string) ($row['category_name'] ?? ''),
            group: new ProductGroup(
                (int) $row['group_id'],
                (string) $row['sku'],
                (float) $row['price'],
                (int) ($row['is_active'] ?? 1) === 1
            )
        );
        $product->languageCode = (string) $row['language_code'];

        return $product;
    }
}
