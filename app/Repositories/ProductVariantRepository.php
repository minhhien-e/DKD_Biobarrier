<?php

class ProductVariantRepository implements ProductVariantRepositoryInterface
{
    private AttributeRegistry $attributeRegistry;

    public function __construct(private PDO $pdo, ?AttributeRegistry $attributeRegistry = null)
    {
        $this->attributeRegistry = $attributeRegistry ?? new AttributeRegistry(new AttributeRepository($pdo));
    }

    /** @return ProductVariantGroup[] */
    public function findGroupsByProductGroupId(int $productGroupId, bool $onlyActive = false): array
    {
        $sql = 'SELECT pvg.*,
                       pvg.price AS own_price,
                       pvg.discount_percent AS own_discount_percent,
                       COALESCE(pvg.price, pg.default_price, 0) AS effective_price,
                       COALESCE(pvg.discount_percent, pg.default_discount_percent, 0) AS effective_discount_percent
                FROM `product_variant_groups` pvg
                JOIN `product_groups` pg ON pg.id = pvg.product_group_id
                WHERE pvg.product_group_id = :product_group_id';
        if ($onlyActive) {
            $sql .= ' AND pvg.is_active = 1';
        }
        $sql .= ' ORDER BY pvg.sort_order ASC, pvg.id ASC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':product_group_id' => $productGroupId]);

        return array_map(fn(array $row): ProductVariantGroup => $this->hydrateGroup($row), $stmt->fetchAll());
    }

    public function findGroupById(int $variantGroupId): ?ProductVariantGroup
    {
        $stmt = $this->pdo->prepare(
            'SELECT pvg.*,
                    pvg.price AS own_price,
                    pvg.discount_percent AS own_discount_percent,
                    COALESCE(pvg.price, pg.default_price, 0) AS effective_price,
                    COALESCE(pvg.discount_percent, pg.default_discount_percent, 0) AS effective_discount_percent
             FROM `product_variant_groups` pvg
             JOIN `product_groups` pg ON pg.id = pvg.product_group_id
             WHERE pvg.id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $variantGroupId]);
        $row = $stmt->fetch();

        return $row ? $this->hydrateGroup($row) : null;
    }

    /** @return ProductVariant[] */
    public function findByProductGroupId(int $productGroupId, ?string $language = null, bool $onlyActive = false): array
    {
        $sql = 'SELECT pv.*, pvg.product_group_id, pvg.sku, pvg.attribute_ids, pvg.image,
                       pvg.price AS own_price, pvg.discount_percent AS own_discount_percent,
                       COALESCE(pvg.price, pg.default_price, 0) AS group_price,
                       pvg.stock_quantity,
                       COALESCE(pvg.discount_percent, pg.default_discount_percent, 0) AS discount_percent,
                       pvg.is_active, pvg.sort_order
                FROM `product_variants` pv
                JOIN `product_variant_groups` pvg ON pvg.id = pv.variant_group_id
                JOIN `product_groups` pg ON pg.id = pvg.product_group_id
                WHERE pvg.product_group_id = :product_group_id';
        $params = [':product_group_id' => $productGroupId];

        if ($onlyActive) {
            $sql .= ' AND pvg.is_active = 1';
        }
        if ($language !== null) {
            $sql .= ' AND pv.language_code = :language';
            $params[':language'] = $language;
        }
        $sql .= ' ORDER BY pvg.sort_order ASC, pvg.id ASC, pv.id ASC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return array_map(fn(array $row): ProductVariant => $this->hydrateVariant($row), $this->attributeRegistry->localizeRows($stmt->fetchAll()));
    }

    /** @return ProductVariant[] */
    public function findByVariantGroupId(int $variantGroupId): array
    {
        $sql = 'SELECT pv.*, pvg.product_group_id, pvg.sku, pvg.attribute_ids, pvg.image,
                       pvg.price AS own_price, pvg.discount_percent AS own_discount_percent,
                       COALESCE(pvg.price, pg.default_price, 0) AS group_price,
                       pvg.stock_quantity,
                       COALESCE(pvg.discount_percent, pg.default_discount_percent, 0) AS discount_percent,
                       pvg.is_active, pvg.sort_order
                FROM `product_variants` pv
                JOIN `product_variant_groups` pvg ON pvg.id = pv.variant_group_id
                JOIN `product_groups` pg ON pg.id = pvg.product_group_id
                WHERE pv.variant_group_id = :variant_group_id
                ORDER BY pv.id ASC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':variant_group_id' => $variantGroupId]);

        return array_map(fn(array $row): ProductVariant => $this->hydrateVariant($row), $this->attributeRegistry->localizeRows($stmt->fetchAll()));
    }

    public function findByVariantGroupAndLanguage(int $variantGroupId, string $language): ?ProductVariant
    {
        $sql = 'SELECT pv.*, pvg.product_group_id, pvg.sku, pvg.attribute_ids, pvg.image,
                       pvg.price AS own_price, pvg.discount_percent AS own_discount_percent,
                       COALESCE(pvg.price, pg.default_price, 0) AS group_price,
                       pvg.stock_quantity,
                       COALESCE(pvg.discount_percent, pg.default_discount_percent, 0) AS discount_percent,
                       pvg.is_active, pvg.sort_order
                FROM `product_variants` pv
                JOIN `product_variant_groups` pvg ON pvg.id = pv.variant_group_id
                JOIN `product_groups` pg ON pg.id = pvg.product_group_id
                WHERE pv.variant_group_id = :variant_group_id AND pv.language_code = :language
                LIMIT 1';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':variant_group_id' => $variantGroupId,
            ':language' => $language,
        ]);
        $row = $stmt->fetch();

        return $row ? $this->hydrateVariant($this->attributeRegistry->localizeRows([$row])[0]) : null;
    }

    public function findById(int $id): ?ProductVariant
    {
        $sql = 'SELECT pv.*, pvg.product_group_id, pvg.sku, pvg.attribute_ids, pvg.image,
                       pvg.price AS own_price, pvg.discount_percent AS own_discount_percent,
                       COALESCE(pvg.price, pg.default_price, 0) AS group_price,
                       pvg.stock_quantity,
                       COALESCE(pvg.discount_percent, pg.default_discount_percent, 0) AS discount_percent,
                       pvg.is_active, pvg.sort_order
                FROM `product_variants` pv
                JOIN `product_variant_groups` pvg ON pvg.id = pv.variant_group_id
                JOIN `product_groups` pg ON pg.id = pvg.product_group_id
                WHERE pv.id = :id
                LIMIT 1';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return $row ? $this->hydrateVariant($this->attributeRegistry->localizeRows([$row])[0]) : null;
    }

    /** @param array<string, mixed> $data */
    public function createGroup(array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO `product_variant_groups` (`product_group_id`, `sku`, `price`, `stock_quantity`, `discount_percent`, `is_active`, `sort_order`)
             VALUES (:product_group_id, :sku, :price, :stock_quantity, :discount_percent, :is_active, :sort_order)'
        );
        $price = array_key_exists('price', $data) && $data['price'] !== null && $data['price'] !== ''
            ? max(0.0, round((float) $data['price']))
            : null;
        $discountPercent = array_key_exists('discount_percent', $data) && $data['discount_percent'] !== null && $data['discount_percent'] !== ''
            ? min(100, max(0, (int) $data['discount_percent']))
            : null;
        $stmt->execute([
            ':product_group_id' => (int) $data['product_group_id'],
            ':sku' => trim((string) ($data['sku'] ?? '')),
            ':price' => $price,
            ':stock_quantity' => max(0, (int) ($data['stock_quantity'] ?? 0)),
            ':discount_percent' => $discountPercent,
            ':is_active' => isset($data['is_active']) ? (!empty($data['is_active']) ? 1 : 0) : 1,
            ':sort_order' => (int) ($data['sort_order'] ?? 0),
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /** @param array<string, mixed> $data */
    public function updateGroup(int $variantGroupId, array $data): bool
    {
        $allowed = ['sku', 'price', 'stock_quantity', 'discount_percent', 'is_active', 'sort_order'];
        $fields = [];
        $params = [':id' => $variantGroupId];

        foreach ($allowed as $col) {
            if (!array_key_exists($col, $data)) {
                continue;
            }
            $fields[] = "`{$col}` = :{$col}";
            $params[":{$col}"] = match ($col) {
                'sku' => trim((string) $data[$col]),
                'price' => ($data[$col] === null || $data[$col] === '') ? null : max(0.0, round((float) $data[$col])),
                'stock_quantity' => max(0, (int) $data[$col]),
                'discount_percent' => ($data[$col] === null || $data[$col] === '') ? null : min(100, max(0, (int) $data[$col])),
                'is_active' => !empty($data[$col]) ? 1 : 0,
                'sort_order' => (int) $data[$col],
            };
        }

        if ($fields === []) {
            return true;
        }

        $sql = 'UPDATE `product_variant_groups` SET ' . implode(', ', $fields) . ' WHERE `id` = :id';
        return $this->pdo->prepare($sql)->execute($params);
    }

    public function saveSelection(int $variantGroupId, ?array $attributeIds, string $image, string $language): void
    {
        PdoTransaction::run($this->pdo, function () use ($variantGroupId, $attributeIds, $image, $language): void {
            if ($attributeIds !== null && $attributeIds !== []) {
                foreach ($attributeIds as $id) {
                    if (!is_int($id) || $id < 1) {
                        throw new ValidationException('ID thuộc tính không hợp lệ.');
                    }
                }
                $placeholders = implode(',', array_fill(0, count($attributeIds), '?'));
                $groups = $this->pdo->prepare("SELECT COUNT(*) FROM attribute_groups WHERE id IN ($placeholders)");
                $groups->execute(array_values($attributeIds));
                if ((int) $groups->fetchColumn() !== count($attributeIds)) {
                    throw new ValidationException('Thuộc tính không tồn tại.');
                }
            }

            $json = $attributeIds === null ? null : json_encode(array_values($attributeIds), JSON_THROW_ON_ERROR);
            $this->pdo->prepare('UPDATE product_variant_groups SET image=?, attribute_ids=COALESCE(?,attribute_ids) WHERE id=?')
                ->execute([$image, $json, $variantGroupId]);
            $this->pdo->prepare('INSERT INTO product_variants (variant_group_id,language_code,price)
                SELECT vg.id,p.language_code,COALESCE(vg.price,pg.default_price,0) FROM product_variant_groups vg
                JOIN product_groups pg ON pg.id=vg.product_group_id
                JOIN products p ON p.group_id=vg.product_group_id
                WHERE vg.id=? AND (vg.attribute_ids IS NOT NULL OR p.language_code=?)
                ON DUPLICATE KEY UPDATE product_variants.id=product_variants.id')
                ->execute([$variantGroupId, $language]);
        });
    }

    public function deleteGroup(int $variantGroupId): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM `product_variant_groups` WHERE `id` = :id');
        return $stmt->execute([':id' => $variantGroupId]);
    }

    /** @param array<string, mixed> $data */
    public function upsertVariant(int $variantGroupId, string $languageCode, array $data): int
    {
        $sql = 'INSERT INTO `product_variants` (`variant_group_id`, `language_code`, `price`)
                VALUES (:variant_group_id, :language_code, :price)
                ON DUPLICATE KEY UPDATE
                    `id` = LAST_INSERT_ID(`id`),
                    `price` = VALUES(`price`)';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':variant_group_id' => $variantGroupId,
            ':language_code' => $languageCode,
            ':price' => max(0.0, (float) ($data['price'] ?? 0)),
        ]);

        $id = (int) $this->pdo->lastInsertId();
        if ($id > 0) {
            return $id;
        }

        return $this->findByVariantGroupAndLanguage($variantGroupId, $languageCode)?->id ?? 0;
    }

    public function deleteVariant(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM `product_variants` WHERE `id` = :id');
        return $stmt->execute([':id' => $id]);
    }

    public function getTotalStockByProductGroupId(int $productGroupId): int
    {
        $stmt = $this->pdo->prepare(
            'SELECT COALESCE(SUM(`stock_quantity`), 0) FROM `product_variant_groups`
             WHERE `product_group_id` = :product_group_id AND `is_active` = 1'
        );
        $stmt->execute([':product_group_id' => $productGroupId]);

        return max(0, (int) $stmt->fetchColumn());
    }

    /** @param array<string, mixed> $row */
    private function hydrateGroup(array $row): ProductVariantGroup
    {
        $ownPrice = array_key_exists('own_price', $row)
            ? ($row['own_price'] !== null ? (float) $row['own_price'] : null)
            : ($row['price'] !== null ? (float) $row['price'] : null);
        $ownDiscount = array_key_exists('own_discount_percent', $row)
            ? ($row['own_discount_percent'] !== null ? min(100, max(0, (int) $row['own_discount_percent'])) : null)
            : ($row['discount_percent'] !== null ? min(100, max(0, (int) $row['discount_percent'])) : null);

        return new ProductVariantGroup(
            id: (int) $row['id'],
            productGroupId: (int) $row['product_group_id'],
            sku: (string) ($row['sku'] ?? ''),
            price: (float) ($row['effective_price'] ?? $row['price'] ?? 0),
            stockQuantity: max(0, (int) ($row['stock_quantity'] ?? 0)),
            discountPercent: min(100, max(0, (int) ($row['effective_discount_percent'] ?? $row['discount_percent'] ?? 0))),
            isActive: (int) ($row['is_active'] ?? 1) === 1,
            sortOrder: (int) ($row['sort_order'] ?? 0),
            attributeIds: isset($row['attribute_ids']) ? json_decode($row['attribute_ids'], true, flags: JSON_THROW_ON_ERROR) : null,
            image: (string) ($row['image'] ?? ''),
            ownPrice: $ownPrice,
            ownDiscountPercent: $ownDiscount
        );
    }

    /** @param array<string, mixed> $row */
    private function hydrateVariant(array $row): ProductVariant
    {
        $groupPrice = (float) ($row['group_price'] ?? $row['price'] ?? 0);
        $ownPrice = array_key_exists('own_price', $row) && $row['own_price'] !== null ? (float) $row['own_price'] : null;
        $ownDiscount = array_key_exists('own_discount_percent', $row) && $row['own_discount_percent'] !== null
            ? min(100, max(0, (int) $row['own_discount_percent']))
            : null;
        $group = new ProductVariantGroup(
            id: (int) $row['variant_group_id'],
            productGroupId: (int) $row['product_group_id'],
            sku: (string) ($row['sku'] ?? ''),
            price: $groupPrice,
            stockQuantity: max(0, (int) ($row['stock_quantity'] ?? 0)),
            discountPercent: min(100, max(0, (int) ($row['discount_percent'] ?? 0))),
            isActive: (int) ($row['is_active'] ?? 1) === 1,
            sortOrder: (int) ($row['sort_order'] ?? 0),
            attributeIds: isset($row['attribute_ids']) ? json_decode($row['attribute_ids'], true, flags: JSON_THROW_ON_ERROR) : null,
            image: (string) ($row['image'] ?? ''),
            ownPrice: $ownPrice,
            ownDiscountPercent: $ownDiscount
        );

        return new ProductVariant(
            id: (int) $row['id'],
            variantGroupId: (int) $row['variant_group_id'],
            languageCode: (string) $row['language_code'],
            attributes: $row['localized_attributes'],
            price: $groupPrice,
            group: $group
        );
    }
}
