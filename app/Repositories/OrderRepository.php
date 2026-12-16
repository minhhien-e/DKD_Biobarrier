<?php

class OrderRepository implements OrderRepositoryInterface
{
    public function lockOrder(int $id): void
    {
        $stmt = $this->pdo->prepare('SELECT id FROM orders WHERE id=? FOR UPDATE');
        $stmt->execute([$id]);
        $stmt->fetchAll();
    }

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
                (`order_code`, `idempotency_key`, `customer_id`, `customer_name`, `customer_phone_country`, `customer_phone`, `customer_email`, `shipping_admin_address`, `shipping_address`, `note`, `language_code`, `total_amount`, `status`, `stock_restored`, subtotal, shipping_fee, voucher_snapshots, voucher_id, voucher_code, voucher_name, voucher_type, voucher_value, voucher_discount_amount, voucher_shipping_discount_amount, voucher_discount_target, voucher_min_order_amount, voucher_max_discount_amount)
             VALUES
                (:order_code, :idempotency_key, :customer_id, :customer_name, :customer_phone_country, :customer_phone, :customer_email, :shipping_admin_address, :shipping_address, :note, :language_code, :total_amount, :status, 0, :subtotal, :shipping_fee, :voucher_snapshots, :voucher_id, :voucher_code, :voucher_name, :voucher_type, :voucher_value, :voucher_discount_amount, :voucher_shipping_discount_amount, :voucher_discount_target, :voucher_min_order_amount, :voucher_max_discount_amount)'
        );
        $stmt->execute([
            ':subtotal' => $orderData['subtotal'] ?? $orderData['total_amount'],
            ':shipping_fee' => $orderData['shipping_fee'] ?? 0,
            ':voucher_snapshots' => isset($orderData['voucher_snapshots']) ? json_encode($orderData['voucher_snapshots'], JSON_THROW_ON_ERROR) : null,
            ':voucher_id' => $orderData['voucher_id'] ?? null,
            ':voucher_code' => $orderData['voucher_code'] ?? null,
            ':voucher_name' => $orderData['voucher_name'] ?? null,
            ':voucher_type' => $orderData['voucher_type'] ?? null,
            ':voucher_value' => $orderData['voucher_value'] ?? null,
            ':voucher_shipping_discount_amount' => $orderData['voucher_shipping_discount_amount'] ?? 0,
            ':voucher_discount_target' => $orderData['voucher_discount_target'] ?? null,
            ':voucher_discount_amount' => $orderData['voucher_discount_amount'] ?? 0,
            ':voucher_min_order_amount' => $orderData['voucher_min_order_amount'] ?? null,
            ':voucher_max_discount_amount' => $orderData['voucher_max_discount_amount'] ?? null,
            ':order_code' => (string) $orderData['order_code'],
            ':idempotency_key' => $orderData['idempotency_key'] ?? null,
            ':customer_id' => isset($orderData['customer_id']) && (int) $orderData['customer_id'] > 0 ? (int) $orderData['customer_id'] : null,
            ':customer_name' => (string) $orderData['customer_name'],
            ':customer_phone_country' => (string) ($orderData['customer_phone_country'] ?? '+84'),
            ':customer_phone' => (string) $orderData['customer_phone'],
            ':customer_email' => (string) ($orderData['customer_email'] ?? ''),
            ':shipping_admin_address' => (string) ($orderData['shipping_admin_address'] ?? ''),
            ':shipping_address' => (string) $orderData['shipping_address'],
            ':note' => (string) ($orderData['note'] ?? ''),
            ':language_code' => (string) ($orderData['language_code'] ?? RequestLanguage::DEFAULT),
            ':total_amount' => round((float) ($orderData['total_amount'] ?? 0)),
            ':status' => $orderData['status'] instanceof OrderStatus
                ? $orderData['status']->value
                : OrderStatus::fromString((string) ($orderData['status'] ?? ''))->value,
        ]);

        $orderId = (int) $this->pdo->lastInsertId();

        if ($itemRows !== []) {
            $itemStmt = $this->pdo->prepare(
                'INSERT INTO `order_items`
                    (`order_id`, `line_number`, `product_group_id`, `variant_group_id`, `language_code`, `product_name`, `product_sku`, `product_image`, `variant_attributes`, `translations`, `unit_price`, `discount_percent`, `final_unit_price`, `currency_code`, `quantity`, `line_total`, `voucher_discount_amount`)
                 VALUES
                    (:order_id, :line_number, :product_group_id, :variant_group_id, :language_code, :product_name, :product_sku, :product_image, :variant_attributes, :translations, :unit_price, :discount_percent, :final_unit_price, \'VND\', :quantity, :line_total, :voucher_discount_amount)'
            );

            foreach ($itemRows as $row) {
                $itemStmt->execute([
                    ':order_id' => $orderId,
                    ':line_number' => (int) $row['line_number'],
                    ':product_group_id' => (int) $row['product_group_id'],
                    ':variant_group_id' => $row['variant_group_id'] !== null ? (int) $row['variant_group_id'] : null,
                    ':language_code' => RequestLanguage::DEFAULT,
                    ':product_name' => (string) $row['product_name'],
                    ':product_sku' => (string) ($row['product_sku'] ?? ''),
                    ':product_image' => (string) ($row['product_image'] ?? ''),
                    ':variant_attributes' => json_encode($row['variant_attributes'] ?? [], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                    ':translations' => json_encode($row['translations'] ?? [], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                    ':unit_price' => round((float) $row['unit_price']),
                    ':discount_percent' => min(100, max(0, (int) ($row['discount_percent'] ?? 0))),
                    ':final_unit_price' => round((float) $row['final_unit_price']),
                    ':quantity' => max(1, (int) $row['quantity']),
                    ':voucher_discount_amount' => $row['voucher_discount_amount'] ?? 0,
                    ':line_total' => round((float) $row['line_total']),
                ]);
            }
        }

        return $orderId;
    }

    public function findById(int $id): ?Order
    {
        $stmt = $this->pdo->prepare('SELECT * FROM `orders` WHERE `id` = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }

        $itemsMap = $this->findItemsByOrderIds([$id]);
        $histories = $this->findHistoriesByOrderId($id);
        return $this->hydrateOrder($row, $itemsMap[$id] ?? [], $histories);
    }

    public function findByCode(string $orderCode): ?Order
    {
        $stmt = $this->pdo->prepare('SELECT * FROM `orders` WHERE `order_code` = :code LIMIT 1');
        $stmt->execute([':code' => trim($orderCode)]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }

        $orderId = (int) $row['id'];
        $itemsMap = $this->findItemsByOrderIds([$orderId]);
        $histories = $this->findHistoriesByOrderId($orderId);
        return $this->hydrateOrder($row, $itemsMap[$orderId] ?? [], $histories);
    }

    /** @param string[] $codes @return Order[] */
    public function findByCodes(array $codes): array
    {
        $clean = array_values(array_unique(array_filter(array_map('trim', $codes), static fn(string $c): bool => $c !== '')));
        if ($clean === []) {
            return [];
        }

        $placeholders = implode(', ', array_fill(0, count($clean), '?'));
        $stmt = $this->pdo->prepare("SELECT * FROM `orders` WHERE `order_code` IN ({$placeholders}) ORDER BY `created_at` DESC, `id` DESC");
        $stmt->execute($clean);
        $rows = $stmt->fetchAll();
        if ($rows === []) {
            return [];
        }

        $orderIds = array_map(static fn(array $r): int => (int) $r['id'], $rows);
        $itemsMap = $this->findItemsByOrderIds($orderIds);

        return array_map(
            fn(array $row): Order => $this->hydrateOrder($row, $itemsMap[(int) $row['id']] ?? [], $this->findHistoriesByOrderId((int) $row['id'])),
            $rows
        );
    }

    /** @return Order[] */
    public function findByPhone(string $phone): array
    {
        $digits = preg_replace('/[^\d]/', '', $phone) ?? '';
        if (strlen($digits) < 6) {
            return [];
        }

        $stmt = $this->pdo->prepare(
            "SELECT * FROM `orders`
             WHERE REPLACE(REPLACE(REPLACE(`customer_phone`, ' ', ''), '-', ''), '.', '') LIKE :phone
             ORDER BY `created_at` DESC, `id` DESC
             LIMIT 20"
        );
        $stmt->execute([':phone' => '%' . $digits]);
        $rows = $stmt->fetchAll();
        if ($rows === []) {
            return [];
        }

        $orderIds = array_map(static fn(array $r): int => (int) $r['id'], $rows);
        $itemsMap = $this->findItemsByOrderIds($orderIds);

        return array_map(
            fn(array $row): Order => $this->hydrateOrder($row, $itemsMap[(int) $row['id']] ?? [], $this->findHistoriesByOrderId((int) $row['id'])),
            $rows
        );
    }

    public function findByIdempotencyKey(string $key): ?Order
    {
        $trimmed = trim($key);
        if ($trimmed === '') {
            return null;
        }

        $stmt = $this->pdo->prepare('SELECT * FROM `orders` WHERE `idempotency_key` = :key LIMIT 1');
        $stmt->execute([':key' => $trimmed]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }

        $orderId = (int) $row['id'];
        $itemsMap = $this->findItemsByOrderIds([$orderId]);
        $histories = $this->findHistoriesByOrderId($orderId);
        return $this->hydrateOrder($row, $itemsMap[$orderId] ?? [], $histories);
    }

    /**
     * @return array{items: Order[], total: int, page: int, perPage: int, totalPages: int}
     */
    public function searchPaginated(
        string $term = '',
        ?string $status = null,
        ?string $dateFrom = null,
        ?string $dateTo = null,
        int $page = 1,
        int $perPage = 15,
        ?int $customerId = null
    ): array {
        $conditions = [];
        $params = [];

        if ($customerId !== null && $customerId > 0) {
            $conditions[] = 'o.`customer_id` = ?';
            $params[] = $customerId;
        }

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
                . ' OR ' . SqlLike::match('o.`customer_email`')
                . ' OR EXISTS (SELECT 1 FROM `order_items` oi WHERE oi.`order_id` = o.`id` AND (' . SqlLike::match('oi.`product_name`') . ' OR ' . SqlLike::match('oi.`product_sku`') . '))'
                . ')';
            array_push($params, $pattern, $pattern, $pattern, $pattern, $pattern, $pattern);
        }

        $whereSql = $conditions !== [] ? (' WHERE ' . implode(' AND ', $conditions)) : '';

        $countStmt = $this->pdo->prepare("SELECT COUNT(*) FROM `orders` o{$whereSql}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $perPage = max(1, min(100, $perPage));
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page = max(1, min($page, $totalPages));
        $offset = ($page - 1) * $perPage;

        $sql = "SELECT o.* FROM `orders` o{$whereSql} ORDER BY o.`created_at` DESC, o.`id` DESC LIMIT {$perPage} OFFSET {$offset}";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        $items = [];
        if ($rows !== []) {
            $orderIds = array_map(static fn(array $r): int => (int) $r['id'], $rows);
            $itemsMap = $this->findItemsByOrderIds($orderIds);
            $items = array_map(
                fn(array $row): Order => $this->hydrateOrder($row, $itemsMap[(int) $row['id']] ?? [], []),
                $rows
            );
        }

        return [
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'perPage' => $perPage,
            'totalPages' => $totalPages,
        ];
    }

    public function updateStatus(int $id, OrderStatus $status): bool
    {
        $stmt = $this->pdo->prepare('UPDATE `orders` SET `status` = :status WHERE `id` = :id');
        return $stmt->execute([':status' => $status->value, ':id' => $id]);
    }

    public function updateShippingAddress(int $id, string $adminAddress, string $detailAddress): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE `orders`
             SET `shipping_admin_address` = :admin_address,
                 `shipping_address` = :detail_address
             WHERE `id` = :id'
        );
        return $stmt->execute([
            ':admin_address' => trim($adminAddress),
            ':detail_address' => trim($detailAddress),
            ':id' => $id,
        ]);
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

    public function restoreVariantStock(int $variantGroupId, int $quantity): void
    {
        if ($variantGroupId <= 0 || $quantity <= 0) {
            return;
        }

        $stmt = $this->pdo->prepare(
            'UPDATE `product_variant_groups`
             SET `stock_quantity` = `stock_quantity` + :qty
             WHERE `id` = :id'
        );
        $stmt->execute([
            ':qty' => $quantity,
            ':id' => $variantGroupId,
        ]);
    }

    public function markStockRestored(int $orderId): bool
    {
        $stmt = $this->pdo->prepare('UPDATE `orders` SET `stock_restored` = 1 WHERE `id` = :id AND `stock_restored` = 0');
        $stmt->execute([':id' => $orderId]);
        return $stmt->rowCount() > 0;
    }

    public function addStatusHistory(int $orderId, ?string $fromStatus, string $toStatus, string $note = '', string $changedBy = 'system'): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO `order_status_histories` (`order_id`, `from_status`, `to_status`, `note`, `changed_by`)
             VALUES (:order_id, :from_status, :to_status, :note, :changed_by)'
        );
        $stmt->execute([
            ':order_id' => $orderId,
            ':from_status' => $fromStatus,
            ':to_status' => $toStatus,
            ':note' => mb_substr(trim($note), 0, 255, 'UTF-8'),
            ':changed_by' => mb_substr(trim($changedBy) ?: 'system', 0, 100, 'UTF-8'),
        ]);
    }

    /**
     * @param int[] $orderIds
     * @return array<int, OrderItem[]>
     */
    private function findItemsByOrderIds(array $orderIds): array
    {
        if ($orderIds === []) {
            return [];
        }

        $placeholders = implode(', ', array_fill(0, count($orderIds), '?'));
        $sql = "SELECT * FROM `order_items`
                WHERE `order_id` IN ({$placeholders})
                ORDER BY `order_id` ASC, `line_number` ASC, `id` ASC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($orderIds);

        $grouped = [];
        foreach ($stmt->fetchAll() as $row) {
            $oid = (int) $row['order_id'];
            $grouped[$oid][] = $this->hydrateItem($row);
        }

        return $grouped;
    }

    public function markAdminDelivered(int $orderId): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE `orders` SET `admin_delivered_at` = COALESCE(`admin_delivered_at`, CURRENT_TIMESTAMP) WHERE `id` = :id'
        );
        $stmt->execute([':id' => $orderId]);
    }

    public function markCustomerReceived(int $orderId): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE `orders` SET `customer_received_at` = COALESCE(`customer_received_at`, CURRENT_TIMESTAMP) WHERE `id` = :id'
        );
        $stmt->execute([':id' => $orderId]);
    }

    /** @return array<int, array{id: int, from_status: ?string, to_status: string, note: string, changed_by: string, created_at: string}> */
    private function findHistoriesByOrderId(int $orderId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT `id`, `from_status`, `to_status`, `note`, `changed_by`, `created_at`
             FROM `order_status_histories`
             WHERE `order_id` = :order_id
             ORDER BY `created_at` DESC, `id` DESC'
        );
        $stmt->execute([':order_id' => $orderId]);
        return $stmt->fetchAll();
    }

    /**
     * @param array<string, mixed> $row
     * @param OrderItem[] $items
     * @param array<int, array<string, mixed>> $histories
     */
    private function hydrateOrder(array $row, array $items, array $histories): Order
    {
        return new Order(
            id: (int) $row['id'],
            orderCode: (string) $row['order_code'],
            idempotencyKey: $row['idempotency_key'] !== null ? (string) $row['idempotency_key'] : null,
            customerName: (string) $row['customer_name'],
            customerPhoneCountry: (string) ($row['customer_phone_country'] ?? '+84'),
            customerPhone: (string) $row['customer_phone'],
            customerEmail: (string) ($row['customer_email'] ?? ''),
            shippingAdminAddress: (string) ($row['shipping_admin_address'] ?? ''),
            shippingAddress: (string) $row['shipping_address'],
            note: (string) ($row['note'] ?? ''),
            languageCode: (string) ($row['language_code'] ?? RequestLanguage::DEFAULT),
            totalAmount: (float) ($row['total_amount'] ?? 0),
            status: OrderStatus::fromString((string) ($row['status'] ?? '')),
            stockRestored: (int) ($row['stock_restored'] ?? 0) === 1,
            createdAt: (string) ($row['created_at'] ?? ''),
            items: $items,
            subtotal: (float)($row['subtotal'] ?? $row['total_amount']),
            shippingFee: (float)($row['shipping_fee'] ?? 0),
            voucherSnapshots: json_decode($row['voucher_snapshots'] ?? 'null', true, flags: JSON_THROW_ON_ERROR) ?? [],
            voucher: array_intersect_key($row, array_flip(['voucher_id', 'voucher_code', 'voucher_discount_target', 'voucher_shipping_discount_amount', 'voucher_name', 'voucher_type', 'voucher_value', 'voucher_discount_amount', 'voucher_min_order_amount', 'voucher_max_discount_amount'])),
            statusHistories: $histories,
            customerId: isset($row['customer_id']) && $row['customer_id'] !== null ? (int) $row['customer_id'] : null,
            adminDeliveredAt: isset($row['admin_delivered_at']) && $row['admin_delivered_at'] !== null ? (string) $row['admin_delivered_at'] : null,
            customerReceivedAt: isset($row['customer_received_at']) && $row['customer_received_at'] !== null ? (string) $row['customer_received_at'] : null
        );
    }

    /** @param array<string, mixed> $row */
    private function hydrateItem(array $row): OrderItem
    {
        $rawAttrs = json_decode((string) ($row['variant_attributes'] ?? '[]'), true);
        $rawTranslations = json_decode((string) ($row['translations'] ?? '[]'), true);

        return new OrderItem(
            id: (int) $row['id'],
            orderId: (int) $row['order_id'],
            lineNumber: (int) $row['line_number'],
            productGroupId: (int) $row['product_group_id'],
            variantGroupId: $row['variant_group_id'] !== null ? (int) $row['variant_group_id'] : null,
            productName: (string) $row['product_name'],
            productSku: (string) ($row['product_sku'] ?? ''),
            productImage: (string) ($row['product_image'] ?? ''),
            variantAttributes: is_array($rawAttrs) ? $rawAttrs : [],
            translations: is_array($rawTranslations) ? $rawTranslations : [],
            unitPrice: (float) $row['unit_price'],
            discountPercent: (int) ($row['discount_percent'] ?? 0),
            finalUnitPrice: (float) $row['final_unit_price'],
            quantity: (int) $row['quantity'],
            voucherDiscountAmount: isset($row['voucher_discount_amount']) ? (float)$row['voucher_discount_amount'] : null,
            lineTotal: (float) $row['line_total']
        );
    }
}
