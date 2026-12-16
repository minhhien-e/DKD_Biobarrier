<?php

final class CartItemRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    public function getStockQuantity(int $productGroupId, ?int $variantGroupId = null): int
    {
        if ($variantGroupId !== null && $variantGroupId > 0) {
            $stmt = $this->pdo->prepare(
                'SELECT pvg.stock_quantity
                 FROM `product_variant_groups` pvg
                 JOIN `product_groups` g ON g.id = pvg.product_group_id AND g.is_active = 1
                 WHERE pvg.id = :variant_group_id AND pvg.product_group_id = :product_group_id AND pvg.is_active = 1
                 LIMIT 1'
            );
            $stmt->execute([
                ':variant_group_id' => $variantGroupId,
                ':product_group_id' => $productGroupId,
            ]);
            return max(0, (int) ($stmt->fetchColumn() ?: 0));
        }

        $stmt = $this->pdo->prepare(
            'SELECT COALESCE(SUM(pvg.stock_quantity), 0)
             FROM `product_variant_groups` pvg
             JOIN `product_groups` g ON g.id = pvg.product_group_id AND g.is_active = 1
             WHERE pvg.product_group_id = :id AND pvg.is_active = 1'
        );
        $stmt->execute([':id' => $productGroupId]);
        return max(0, (int) ($stmt->fetchColumn() ?: 0));
    }

    public function linesForMerge(int $cartId): array
    {
        $stmt = $this->pdo->prepare('SELECT product_group_id,variant_group_id,quantity FROM cart_items WHERE cart_id=? ORDER BY id FOR UPDATE');
        $stmt->execute([$cartId]);
        return $stmt->fetchAll();
    }

    public function lineQuantity(int $cartId, int $group, ?int $variant): int
    {
        $stmt = $this->pdo->prepare('SELECT quantity FROM cart_items WHERE cart_id=? AND product_group_id=? AND variant_group_id <=> ?');
        $stmt->execute([$cartId, $group, $variant]);
        return (int)$stmt->fetchColumn();
    }

    public function findDefaultVariantGroupId(int $productGroupId): ?int
    {
        $stmt = $this->pdo->prepare(
            'SELECT `id` FROM `product_variant_groups`
             WHERE `product_group_id` = :product_group_id AND `is_active` = 1
             ORDER BY `sort_order` ASC, `id` ASC
             LIMIT 1'
        );
        $stmt->execute([':product_group_id' => $productGroupId]);
        $id = $stmt->fetchColumn();

        return $id !== false ? (int) $id : null;
    }

    /** @return CartItem[] */
    public function findByCartId(int $cartId, string $language = RequestLanguage::DEFAULT, bool $includeUnavailable = true): array
    {
        $sql = 'SELECT ci.id AS cart_item_id, ci.cart_id, ci.product_group_id, ci.variant_group_id, ci.quantity,
                       p.id AS product_id, p.name, p.slug, p.language_code,
                       COALESCE(pvg.price, 0) AS price,
                       COALESCE(pvg.sku, \'\') AS sku,
                       CASE WHEN LENGTH(pvg.image)>0 THEN pvg.image ELSE g.image END AS group_image, g.is_active, g.sort_order,
                       COALESCE((SELECT SUM(pvg2.stock_quantity) FROM `product_variant_groups` pvg2 WHERE pvg2.product_group_id = g.id AND pvg2.is_active = 1), 0) AS stock_quantity,
                       pvg.sku AS variant_sku, pvg.price AS variant_price, pvg.stock_quantity AS variant_stock_quantity, pvg.discount_percent AS variant_discount_percent, pvg.is_active AS variant_is_active, pvg.sort_order AS variant_sort_order,
                       pvg.attribute_ids, pvg.image AS variant_image, pv.id AS variant_id, pv.attributes
                FROM `cart_items` ci
                LEFT JOIN `product_groups` g ON g.id = ci.product_group_id
                LEFT JOIN `products` p ON p.group_id = g.id AND p.language_code IN (:language, :default_language)
                LEFT JOIN `product_variant_groups` pvg ON pvg.id = ci.variant_group_id AND pvg.is_active = 1
                LEFT JOIN `product_variants` pv ON pv.variant_group_id = pvg.id AND pv.language_code = p.language_code
                WHERE ci.cart_id = :token ' . ($includeUnavailable ? '' : 'AND g.is_active = 1 AND p.id IS NOT NULL') . '
                ORDER BY ci.id ASC, (p.language_code = :preferred_language) DESC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':language' => $language,
            ':default_language' => RequestLanguage::DEFAULT,
            ':preferred_language' => $language,
            ':token' => $cartId,
        ]);

        $rows = [];
        foreach ($stmt->fetchAll() as $row) {
            $itemId = (int) $row['cart_item_id'];
            if (!isset($rows[$itemId]) || (string) $row['language_code'] === $language) {
                $rows[$itemId] = $row;
            }
        }

        return array_map(fn(array $row): CartItem => $this->hydrate($row), (new AttributeRepository($this->pdo))->localizeRows(array_values($rows)));
    }

    public function findItem(int $cartId, int $productGroupId, ?int $variantGroupId = null, string $language = RequestLanguage::DEFAULT): ?CartItem
    {
        $variantCondition = $variantGroupId !== null ? 'ci.variant_group_id = :variant_group_id' : 'ci.variant_group_id IS NULL';
        $sql = "SELECT ci.id AS cart_item_id, ci.cart_id, ci.product_group_id, ci.variant_group_id, ci.quantity,
                       p.id AS product_id, p.name, p.slug, p.language_code,
                       COALESCE(pvg.price, 0) AS price,
                       COALESCE(pvg.sku, '') AS sku,
                       CASE WHEN LENGTH(pvg.image)>0 THEN pvg.image ELSE g.image END AS group_image, g.is_active, g.sort_order,
                       COALESCE((SELECT SUM(pvg2.stock_quantity) FROM `product_variant_groups` pvg2 WHERE pvg2.product_group_id = g.id AND pvg2.is_active = 1), 0) AS stock_quantity,
                       pvg.sku AS variant_sku, pvg.price AS variant_price, pvg.stock_quantity AS variant_stock_quantity, pvg.discount_percent AS variant_discount_percent, pvg.is_active AS variant_is_active, pvg.sort_order AS variant_sort_order,
                       pvg.attribute_ids, pvg.image AS variant_image, pv.id AS variant_id, pv.attributes
                FROM `cart_items` ci
                JOIN `product_groups` g ON g.id = ci.product_group_id AND g.is_active = 1
                JOIN `products` p ON p.group_id = g.id AND p.language_code IN (:language, :default_language)
                LEFT JOIN `product_variant_groups` pvg ON pvg.id = ci.variant_group_id AND pvg.is_active = 1
                LEFT JOIN `product_variants` pv ON pv.variant_group_id = pvg.id AND pv.language_code = p.language_code
                WHERE ci.cart_id = :token AND ci.product_group_id = :group_id AND {$variantCondition}
                ORDER BY (p.language_code = :preferred_language) DESC
                LIMIT 1";

        $params = [
            ':language' => $language,
            ':default_language' => RequestLanguage::DEFAULT,
            ':preferred_language' => $language,
            ':token' => $cartId,
            ':group_id' => $productGroupId,
        ];
        if ($variantGroupId !== null) {
            $params[':variant_group_id'] = $variantGroupId;
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();

        return $row ? $this->hydrate((new AttributeRepository($this->pdo))->localizeRows([$row])[0]) : null;
    }

    public function upsertItem(int $cartId, int $productGroupId, ?int $variantGroupId, int $quantity): void
    {
        $sql = 'INSERT INTO `cart_items` (`cart_id`, `product_group_id`, `variant_group_id`, `quantity`)
                VALUES (:token, :group_id, :variant_group_id, :quantity)
                ON DUPLICATE KEY UPDATE `quantity` = `quantity` + VALUES(`quantity`)';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':token' => $cartId,
            ':group_id' => $productGroupId,
            ':variant_group_id' => $variantGroupId,
            ':quantity' => max(1, $quantity),
        ]);
    }

    public function updateQuantity(int $cartId, int $productGroupId, ?int $variantGroupId, int $quantity): bool
    {
        $variantCondition = $variantGroupId !== null ? '`variant_group_id` = :variant_group_id' : '`variant_group_id` IS NULL';
        $params = [
            ':quantity' => max(1, $quantity),
            ':token' => $cartId,
            ':group_id' => $productGroupId,
        ];
        if ($variantGroupId !== null) {
            $params[':variant_group_id'] = $variantGroupId;
        }

        $stmt = $this->pdo->prepare("UPDATE `cart_items` SET `quantity` = :quantity WHERE `cart_id` = :token AND `product_group_id` = :group_id AND {$variantCondition}");
        return $stmt->execute($params);
    }

    public function removeItem(int $cartId, int $productGroupId, ?int $variantGroupId = null): bool
    {
        $variantCondition = $variantGroupId !== null ? '`variant_group_id` = :variant_group_id' : '`variant_group_id` IS NULL';
        $params = [
            ':token' => $cartId,
            ':group_id' => $productGroupId,
        ];
        if ($variantGroupId !== null) {
            $params[':variant_group_id'] = $variantGroupId;
        }

        $stmt = $this->pdo->prepare("DELETE FROM `cart_items` WHERE `cart_id` = :token AND `product_group_id` = :group_id AND {$variantCondition}");
        return $stmt->execute($params);
    }

    public function clearCart(int $cartId): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM `cart_items` WHERE `cart_id` = :token');
        return $stmt->execute([':token' => $cartId]);
    }

    /** @param array<string, mixed> $row */
    private function hydrate(array $row): CartItem
    {
        $image = trim((string) ($row['group_image'] ?? ''));
        if ($image !== '' && !str_starts_with($image, 'http://') && !str_starts_with($image, 'https://')) {
            $image = APP_URL . '/' . ltrim($image, '/');
        }

        $languageCode = (string) ($row['language_code'] ?? RequestLanguage::DEFAULT);
        $product = new Product(
            id: (int) $row['product_id'],
            name: (string) ($row['name'] ?? ('Sản phẩm #' . $row['product_group_id'])),
            image: $image,
            slug: (string) $row['slug'],
            group: new ProductGroup(
                id: (int) $row['product_group_id'],
                sku: (string) ($row['sku'] ?? ''),
                price: (float) ($row['price'] ?? 0),
                isActive: (int) ($row['is_active'] ?? 1) === 1,
                sortOrder: (int) ($row['sort_order'] ?? 0),
                image: $image,
                stockQuantity: (int) ($row['stock_quantity'] ?? 0)
            ),
            price: (float) ($row['price'] ?? 0)
        );
        $product->languageCode = $languageCode;

        $variantGroupId = $row['variant_group_id'] !== null ? (int) $row['variant_group_id'] : null;
        $variant = null;
        if ($variantGroupId !== null && $row['variant_stock_quantity'] !== null) {
            $variantGroup = new ProductVariantGroup(
                id: $variantGroupId,
                productGroupId: (int) $row['product_group_id'],
                sku: (string) ($row['variant_sku'] ?? ''),
                price: (float) ($row['variant_price'] ?? 0),
                stockQuantity: max(0, (int) ($row['variant_stock_quantity'] ?? 0)),
                discountPercent: min(100, max(0, (int) ($row['variant_discount_percent'] ?? 0))),
                isActive: (int) ($row['variant_is_active'] ?? 1) === 1,
                sortOrder: (int) ($row['variant_sort_order'] ?? 0),
                attributeIds: isset($row['attribute_ids']) ? json_decode($row['attribute_ids'], true, flags: JSON_THROW_ON_ERROR) : null,
                image: (string) ($row['variant_image'] ?? '')
            );
            $variant = new ProductVariant(
                id: $row['variant_id'] !== null ? (int) $row['variant_id'] : null,
                variantGroupId: $variantGroupId,
                languageCode: $languageCode,
                attributes: $row['localized_attributes'],
                price: (float) ($row['variant_price'] ?? 0),
                group: $variantGroup
            );
        }

        return new CartItem(
            id: (int) $row['cart_item_id'],
            cartId: (int) $row['cart_id'],
            productGroupId: (int) $row['product_group_id'],
            variantGroupId: $variantGroupId,
            quantity: (int) $row['quantity'],
            product: $product,
            variant: $variant
        );
    }
}
