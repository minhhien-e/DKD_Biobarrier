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
            $conditions[] = "(matched.category_id IN ({$placeholders}) OR EXISTS (SELECT 1 FROM product_group_categories pgc JOIN categories c ON c.group_id = pgc.category_group_id WHERE pgc.product_group_id = matched.group_id AND c.id IN ({$placeholders})))";
            array_push($params, ...$categoryIds, ...$categoryIds);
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
        return 'SELECT products.*,
                       COALESCE((SELECT pvg.sku FROM product_variant_groups pvg WHERE pvg.product_group_id = product_groups.id AND pvg.is_active = 1 ORDER BY pvg.sort_order ASC, pvg.id ASC LIMIT 1), \'\') AS sku,
                       COALESCE((SELECT COALESCE(pvg.price, product_groups.default_price) FROM product_variant_groups pvg WHERE pvg.product_group_id = product_groups.id AND pvg.is_active = 1 ORDER BY pvg.sort_order ASC, pvg.id ASC LIMIT 1), product_groups.default_price, 0) AS price,
                       product_groups.default_price,
                       product_groups.default_discount_percent,
                       product_groups.attribute_key_order,
                       product_groups.attribute_value_order,
                       product_groups.is_active,
                       product_groups.sort_order,
                       COALESCE((SELECT SUM(pvg.stock_quantity) FROM product_variant_groups pvg WHERE pvg.product_group_id = product_groups.id AND pvg.is_active = 1), 0) AS stock_quantity,
                       product_groups.image AS group_image,
                       product_groups.gallery AS group_gallery,
                       product_groups.tags AS group_tags,
                       categories.name AS category_name,
                       (SELECT GROUP_CONCAT(pgc.category_group_id ORDER BY pgc.category_group_id SEPARATOR \',\')
                        FROM product_group_categories pgc
                        WHERE pgc.product_group_id = products.group_id) AS category_group_ids_csv,
                       (SELECT GROUP_CONCAT(c.id ORDER BY pgc.category_group_id SEPARATOR \',\')
                        FROM product_group_categories pgc
                        JOIN categories c ON c.group_id = pgc.category_group_id AND c.language_code = products.language_code
                        WHERE pgc.product_group_id = products.group_id) AS category_ids_csv,
                       (SELECT GROUP_CONCAT(c.name ORDER BY pgc.category_group_id SEPARATOR \'||\')
                        FROM product_group_categories pgc
                        JOIN categories c ON c.group_id = pgc.category_group_id AND c.language_code = products.language_code
                        WHERE pgc.product_group_id = products.group_id) AS category_names_joined
                FROM products JOIN product_groups ON product_groups.id = products.group_id
                LEFT JOIN categories
                    ON categories.id = products.category_id AND categories.language_code = products.language_code';
    }

    protected function orderBySql(): string
    {
        return 'product_groups.sort_order ASC, products.id ASC';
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
        return $this->findByCategoryIds([$categoryId], $limit, $language);
    }

    /**
     * @param int[] $categoryIds
     * @return Product[]
     */
    public function findByCategoryIds(array $categoryIds, ?int $limit = null, ?string $language = null): array
    {
        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $categoryIds), static fn(int $v): bool => $v > 0)));
        if ($cleanIds === []) {
            return [];
        }

        $placeholders = implode(', ', array_fill(0, count($cleanIds), '?'));
        $where = "WHERE (products.category_id IN ({$placeholders}) OR EXISTS (SELECT 1 FROM product_group_categories pgc JOIN categories c ON c.group_id = pgc.category_group_id WHERE pgc.product_group_id = products.group_id AND c.id IN ({$placeholders})))";
        $params = [...$cleanIds, ...$cleanIds];

        if ($language !== null) {
            $where .= ' AND products.language_code = ?';
            $params[] = $language;
        }

        return $this->findRows($where, $params, $limit);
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
        $shared = array_intersect_key($data, [
            'is_active' => true,
            'sort_order' => true,
            'default_price' => true,
            'default_discount_percent' => true,
            'attribute_key_order' => true,
            'attribute_value_order' => true,
            'image' => true,
            'gallery' => true,
            'tags' => true,
        ]);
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

    /** @param array<int, int> $orders */
    public function reorderGroups(array $orders): int
    {
        if ($orders === []) {
            return 0;
        }

        return PdoTransaction::run($this->pdo, function () use ($orders): int {
            $stmt = $this->pdo->prepare('UPDATE `product_groups` SET `sort_order` = :sort_order WHERE `id` = :id');
            $updated = 0;
            foreach ($orders as $groupId => $sortOrder) {
                $stmt->execute([
                    ':sort_order' => (int) $sortOrder,
                    ':id' => (int) $groupId,
                ]);
                $updated++;
            }
            return $updated;
        });
    }

    /** @param int[] $categoryIds */
    public function syncCategories(int $productId, array $categoryIds): void
    {
        $stmt = $this->pdo->prepare('SELECT `group_id` FROM `products` WHERE `id` = :id');
        $stmt->execute([':id' => $productId]);
        $productGroupId = (int) $stmt->fetchColumn();
        if ($productGroupId <= 0) {
            return;
        }

        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $categoryIds), static fn(int $v): bool => $v > 0)));
        $categoryGroupIds = [];
        if ($cleanIds !== []) {
            $placeholders = implode(', ', array_fill(0, count($cleanIds), '?'));
            $catStmt = $this->pdo->prepare("SELECT DISTINCT `group_id` FROM `categories` WHERE `id` IN ({$placeholders})");
            $catStmt->execute($cleanIds);
            $categoryGroupIds = array_values(array_unique(array_filter(
                array_map('intval', $catStmt->fetchAll(PDO::FETCH_COLUMN)),
                static fn(int $v): bool => $v > 0
            )));
        }

        PdoTransaction::run($this->pdo, function () use ($productGroupId, $categoryGroupIds): void {
            $this->pdo
                ->prepare('DELETE FROM `product_group_categories` WHERE `product_group_id` = :group_id')
                ->execute([':group_id' => $productGroupId]);

            if ($categoryGroupIds === []) {
                return;
            }

            $insertStmt = $this->pdo->prepare('INSERT IGNORE INTO `product_group_categories` (`product_group_id`, `category_group_id`) VALUES (:product_group_id, :category_group_id)');
            foreach ($categoryGroupIds as $catGroupId) {
                $insertStmt->execute([
                    ':product_group_id' => $productGroupId,
                    ':category_group_id' => $catGroupId,
                ]);
            }
        });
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
        $groupImage = $this->resolveUrl((string) (($row['group_image'] ?? '') !== '' ? $row['group_image'] : ($row['image'] ?? '')));

        $rawGallery = json_decode((string) (($row['group_gallery'] ?? null) !== null ? $row['group_gallery'] : ($row['gallery'] ?? '[]')), true);
        $gallery = is_array($rawGallery)
            ? array_map(fn(string $img) => $this->resolveUrl($img), $rawGallery)
            : [];

        $rawTags = json_decode((string) (($row['group_tags'] ?? null) !== null ? $row['group_tags'] : ($row['tags'] ?? '[]')), true);
        $tags = is_array($rawTags) ? array_values($rawTags) : [];

        $rawCategoryGroupIds = (string) ($row['category_group_ids_csv'] ?? '');
        $categoryGroupIds = $rawCategoryGroupIds !== ''
            ? array_values(array_filter(array_map('intval', explode(',', $rawCategoryGroupIds)), static fn(int $v): bool => $v > 0))
            : [];

        $rawCategoryIds = (string) ($row['category_ids_csv'] ?? '');
        $categoryIds = $rawCategoryIds !== ''
            ? array_values(array_filter(array_map('intval', explode(',', $rawCategoryIds)), static fn(int $v): bool => $v > 0))
            : [];

        $rawCategoryNames = (string) ($row['category_names_joined'] ?? '');
        $categoryNames = $rawCategoryNames !== ''
            ? array_values(array_filter(array_map('trim', explode('||', $rawCategoryNames)), static fn(string $v): bool => $v !== ''))
            : [];

        $product = new Product(
            id: (int) $row['id'],
            categoryId: $row['category_id'] !== null ? (int) $row['category_id'] : null,
            name: (string) $row['name'],
            description: (string) ($row['description'] ?? ''),
            shortDescription: (string) ($row['short_description'] ?? ''),
            image: $groupImage,
            slug: (string) $row['slug'],
            badges: $tags,
            gallery: $gallery,
            categoryName: (string) ($row['category_name'] ?? ''),
            group: new ProductGroup(
                id: (int) $row['group_id'],
                sku: (string) $row['sku'],
                price: (float) ($row['price'] ?? 0),
                isActive: (int) ($row['is_active'] ?? 1) === 1,
                sortOrder: (int) ($row['sort_order'] ?? 0),
                image: $groupImage,
                gallery: $gallery,
                badges: $tags,
                categoryGroupIds: $categoryGroupIds,
                stockQuantity: (int) ($row['stock_quantity'] ?? 0),
                defaultPrice: (float) ($row['default_price'] ?? 0),
                defaultDiscountPercent: min(100, max(0, (int) ($row['default_discount_percent'] ?? 0))),
                attributeKeyOrder: is_array($decodedOrder = json_decode((string) ($row['attribute_key_order'] ?? '[]'), true))
                    ? array_values(array_filter(array_map('strval', $decodedOrder), static fn(string $c): bool => $c !== ''))
                    : [],
                attributeValueOrder: is_array($decodedValOrder = json_decode((string) ($row['attribute_value_order'] ?? '[]'), true))
                    ? array_values(array_unique(array_filter(array_map('intval', $decodedValOrder), static fn(int $id): bool => $id > 0)))
                    : []
            ),
            price: (float) ($row['price'] ?? 0),
            categoryIds: $categoryIds,
            categoryNames: $categoryNames
        );
        $product->languageCode = (string) $row['language_code'];

        return $product;
    }
}
