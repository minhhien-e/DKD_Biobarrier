<?php

class OrderRepository implements OrderRepositoryInterface
{
    public function __construct(private PDO $pdo)
    {
    }

    /**
     * @param array<string, mixed> $orderData
     * @param array<int, array<string, mixed>> $itemRows
     */
    public function createOrder(array $orderData, array $itemRows): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO `orders`
                (`order_code`, `customer_name`, `customer_phone_country`, `customer_phone`, `customer_email`, `shipping_address`, `note`, `status`)
             VALUES
                (:order_code, :customer_name, :customer_phone_country, :customer_phone, :customer_email, :shipping_address, :note, :status)'
        );
        $stmt->execute([
            ':order_code' => (string) $orderData['order_code'],
            ':customer_name' => (string) $orderData['customer_name'],
            ':customer_phone_country' => (string) ($orderData['customer_phone_country'] ?? '+84'),
            ':customer_phone' => (string) $orderData['customer_phone'],
            ':customer_email' => (string) ($orderData['customer_email'] ?? ''),
            ':shipping_address' => (string) $orderData['shipping_address'],
            ':note' => (string) ($orderData['note'] ?? ''),
            ':status' => $orderData['status'] instanceof OrderStatus
                ? $orderData['status']->value
                : OrderStatus::fromString((string) ($orderData['status'] ?? ''))->value,
        ]);

        $orderId = (int) $this->pdo->lastInsertId();

        if ($itemRows !== []) {
            $itemStmt = $this->pdo->prepare(
                'INSERT INTO `order_items`
                    (`order_id`, `line_number`, `product_group_id`, `variant_group_id`, `language_code`, `product_name`, `product_sku`, `product_image`, `variant_attributes`, `unit_price`, `discount_percent`, `final_unit_price`, `currency_code`, `quantity`, `line_total`)
                 VALUES
                    (:order_id, :line_number, :product_group_id, :variant_group_id, :language_code, :product_name, :product_sku, :product_image, :variant_attributes, :unit_price, :discount_percent, :final_unit_price, :currency_code, :quantity, :line_total)'
            );

            foreach ($itemRows as $row) {
                $itemStmt->execute([
                    ':order_id' => $orderId,
                    ':line_number' => (int) $row['line_number'],
                    ':product_group_id' => (int) $row['product_group_id'],
                    ':variant_group_id' => $row['variant_group_id'] !== null ? (int) $row['variant_group_id'] : null,
                    ':language_code' => (string) $row['language_code'],
                    ':product_name' => (string) $row['product_name'],
                    ':product_sku' => (string) ($row['product_sku'] ?? ''),
                    ':product_image' => (string) ($row['product_image'] ?? ''),
                    ':variant_attributes' => json_encode($row['variant_attributes'] ?? [], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                    ':unit_price' => (float) $row['unit_price'],
                    ':discount_percent' => min(100, max(0, (int) ($row['discount_percent'] ?? 0))),
                    ':final_unit_price' => (float) $row['final_unit_price'],
                    ':currency_code' => (string) $row['currency_code'],
                    ':quantity' => max(1, (int) $row['quantity']),
                    ':line_total' => (float) $row['line_total'],
                ]);
            }
        }

        return $orderId;
    }

    public function findById(int $id, string $language = RequestLanguage::DEFAULT): ?Order
    {
        $stmt = $this->pdo->prepare('SELECT * FROM `orders` WHERE `id` = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }

        $itemsMap = $this->findItemsByOrderIds([$id], $language);
        return $this->hydrateOrder($row, $itemsMap[$id] ?? []);
    }

    public function findByCode(string $orderCode, string $language = RequestLanguage::DEFAULT): ?Order
    {
        $stmt = $this->pdo->prepare('SELECT * FROM `orders` WHERE `order_code` = :code LIMIT 1');
        $stmt->execute([':code' => trim($orderCode)]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }

        $orderId = (int) $row['id'];
        $itemsMap = $this->findItemsByOrderIds([$orderId], $language);
        return $this->hydrateOrder($row, $itemsMap[$orderId] ?? []);
    }

    /** @return Order[] */
    public function search(
        string $term = '',
        string $language = RequestLanguage::DEFAULT,
        ?string $status = null,
        ?string $dateFrom = null,
        ?string $dateTo = null
    ): array {
        $conditions = [];
        $params = [];

        if ($status !== null && OrderStatus::tryFrom($status) !== null) {
            $conditions[] = 'o.`status` = ?';
            $params[] = $status;
        }

        if ($dateFrom !== null && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
            $conditions[] = 'o.`created_at` >= ?';
            $params[] = $dateFrom . ' 00:00:00';
        }

        if ($dateTo !== null && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
            $conditions[] = 'o.`created_at` <= ?';
            $params[] = $dateTo . ' 23:59:59';
        }

        $trimmed = trim($term);
        if ($trimmed !== '') {
            $pattern = SqlLike::contains($trimmed);
            $conditions[] = '('
                . SqlLike::match('o.`order_code`')
                . ' OR ' . SqlLike::match('o.`customer_name`')
                . ' OR ' . SqlLike::match('o.`customer_phone`')
                . ' OR EXISTS (SELECT 1 FROM `order_items` oi WHERE oi.`order_id` = o.`id` AND oi.`language_code` = ? AND ' . SqlLike::match('oi.`product_name`') . ')'
                . ')';
            array_push($params, $pattern, $pattern, $pattern, $language, $pattern);
        }

        $sql = 'SELECT o.* FROM `orders` o';
        if ($conditions !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }
        $sql .= ' ORDER BY o.`created_at` DESC, o.`id` DESC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();
        if ($rows === []) {
            return [];
        }

        $orderIds = array_map(static fn(array $r): int => (int) $r['id'], $rows);
        $itemsMap = $this->findItemsByOrderIds($orderIds, $language);

        return array_map(
            fn(array $row): Order => $this->hydrateOrder($row, $itemsMap[(int) $row['id']] ?? []),
            $rows
        );
    }

    public function updateStatus(int $id, string $status): bool
    {
        $enum = OrderStatus::tryFrom($status);
        if ($enum === null) {
            return false;
        }

        $stmt = $this->pdo->prepare('UPDATE `orders` SET `status` = :status WHERE `id` = :id');
        return $stmt->execute([':status' => $enum->value, ':id' => $id]);
    }

    public function deductVariantStock(int $variantGroupId, int $quantity): bool
    {
        if ($variantGroupId <= 0 || $quantity <= 0) {
            return false;
        }

        $stmt = $this->pdo->prepare(
            'UPDATE `product_variant_groups`
             SET `stock_quantity` = `stock_quantity` - :qty
             WHERE `id` = :id AND `is_active` = 1 AND `stock_quantity` >= :qty_check'
        );
        $stmt->execute([
            ':qty' => $quantity,
            ':id' => $variantGroupId,
            ':qty_check' => $quantity,
        ]);

        return $stmt->rowCount() > 0;
    }

    /**
     * @param int[] $orderIds
     * @return array<int, OrderItem[]>
     */
    private function findItemsByOrderIds(array $orderIds, string $language): array
    {
        if ($orderIds === []) {
            return [];
        }

        $placeholders = implode(', ', array_fill(0, count($orderIds), '?'));
        $sql = "SELECT * FROM `order_items`
                WHERE `order_id` IN ({$placeholders}) AND `language_code` IN (?, ?)
                ORDER BY `order_id` ASC, `line_number` ASC, `id` ASC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([...$orderIds, $language, RequestLanguage::DEFAULT]);

        $grouped = [];
        foreach ($stmt->fetchAll() as $row) {
            $oid = (int) $row['order_id'];
            $line = (int) $row['line_number'];
            $existing = $grouped[$oid][$line] ?? null;
            if ($existing === null || (string) $row['language_code'] === $language) {
                $grouped[$oid][$line] = $this->hydrateItem($row);
            }
        }

        foreach ($grouped as $oid => $items) {
            ksort($items);
            $grouped[$oid] = array_values($items);
        }

        return $grouped;
    }

    /**
     * @param array<string, mixed> $row
     * @param OrderItem[] $items
     */
    private function hydrateOrder(array $row, array $items): Order
    {
        return new Order(
            id: (int) $row['id'],
            orderCode: (string) $row['order_code'],
            customerName: (string) $row['customer_name'],
            customerPhoneCountry: (string) ($row['customer_phone_country'] ?? '+84'),
            customerPhone: (string) $row['customer_phone'],
            customerEmail: (string) ($row['customer_email'] ?? ''),
            shippingAddress: (string) $row['shipping_address'],
            note: (string) ($row['note'] ?? ''),
            status: OrderStatus::fromString((string) ($row['status'] ?? '')),
            createdAt: (string) ($row['created_at'] ?? ''),
            items: $items
        );
    }

    /** @param array<string, mixed> $row */
    private function hydrateItem(array $row): OrderItem
    {
        $rawAttrs = json_decode((string) ($row['variant_attributes'] ?? '[]'), true);
        return new OrderItem(
            id: (int) $row['id'],
            orderId: (int) $row['order_id'],
            lineNumber: (int) $row['line_number'],
            productGroupId: (int) $row['product_group_id'],
            variantGroupId: $row['variant_group_id'] !== null ? (int) $row['variant_group_id'] : null,
            languageCode: (string) $row['language_code'],
            productName: (string) $row['product_name'],
            productSku: (string) ($row['product_sku'] ?? ''),
            productImage: (string) ($row['product_image'] ?? ''),
            variantAttributes: is_array($rawAttrs) ? $rawAttrs : [],
            unitPrice: (float) $row['unit_price'],
            discountPercent: (int) ($row['discount_percent'] ?? 0),
            finalUnitPrice: (float) $row['final_unit_price'],
            currencyCode: (string) ($row['currency_code'] ?? 'VND'),
            quantity: (int) $row['quantity'],
            lineTotal: (float) $row['line_total']
        );
    }
}
