<?php

final class PdoPromotionRepository implements PromotionRepositoryInterface
{
    public function __construct(private PDO $pdo) {}

    public function findByCouponCode(string $code, bool $forUpdate = false): ?array
    {
        $normalized = strtoupper(trim($code));
        if ($normalized === '') {
            return null;
        }

        $lock = $forUpdate ? ' FOR UPDATE' : '';
        $stmt = $this->pdo->prepare("SELECT * FROM promotion_coupons WHERE code = ? LIMIT 1{$lock}");
        $stmt->execute([$normalized]);
        $couponRow = $stmt->fetch();
        if (!$couponRow) {
            return null;
        }

        $promoStmt = $this->pdo->prepare("SELECT * FROM promotions WHERE id = ? LIMIT 1{$lock}");
        $promoStmt->execute([(int) $couponRow['promotion_id']]);
        $promoRow = $promoStmt->fetch();
        if (!$promoRow) {
            return null;
        }

        $voucherStmt = $this->pdo->prepare('SELECT * FROM promotion_vouchers WHERE promotion_id = ? LIMIT 1');
        $voucherStmt->execute([(int) $promoRow['id']]);
        $voucherRow = $voucherStmt->fetch();
        if (!$voucherRow) {
            return null;
        }

        $condStmt = $this->pdo->prepare('SELECT * FROM promotion_conditions WHERE promotion_id = ? ORDER BY id ASC');
        $condStmt->execute([(int) $promoRow['id']]);
        $conditions = [];
        foreach ($condStmt->fetchAll() as $cRow) {
            $conditions[] = new PromotionCondition(
                id: (int) $cRow['id'],
                type: (string) $cRow['type'],
                config: json_decode((string) ($cRow['config'] ?? '{}'), true) ?: []
            );
        }

        $coupon = new PromotionCoupon(
            id: (int) $couponRow['id'],
            promotionId: (int) $couponRow['promotion_id'],
            code: (string) $couponRow['code'],
            maxUses: $couponRow['max_uses'] !== null ? (int) $couponRow['max_uses'] : null,
            usedCount: (int) $couponRow['used_count'],
            isActive: (bool) $couponRow['is_active']
        );

        $voucher = new PromotionVoucher(
            id: (int) $voucherRow['id'],
            type: (string) $voucherRow['type'],
            config: json_decode((string) ($voucherRow['config'] ?? '{}'), true) ?: [],
            maxDiscountAmount: $voucherRow['max_discount_amount'] !== null ? (int) $voucherRow['max_discount_amount'] : null
        );

        $promotion = new Promotion(
            id: (int) $promoRow['id'],
            name: (string) $promoRow['name'],
            status: (string) $promoRow['status'],
            conditionOperator: (string) ($promoRow['condition_operator'] ?? 'AND'),
            priority: (int) ($promoRow['priority'] ?? 0),
            startsAt: !empty($promoRow['starts_at']) ? new DateTimeImmutable((string) $promoRow['starts_at']) : null,
            endsAt: !empty($promoRow['ends_at']) ? new DateTimeImmutable((string) $promoRow['ends_at']) : null,
            isPublic: (bool) ($promoRow['is_public'] ?? true),
            voucher: $voucher,
            conditions: $conditions,
            description: (string) ($promoRow['description'] ?? '')
        );

        return ['coupon' => $coupon, 'promotion' => $promotion];
    }

    public function getUsageCounts(int $promotionId, string $customerKey, bool $forUpdate = false): array
    {
        $lock = $forUpdate ? ' FOR UPDATE' : '';
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) AS total,
                    COUNT(CASE WHEN customer_key = ? THEN 1 END) AS customer_total
             FROM promotion_usages
             WHERE promotion_id = ? AND status IN ('reserved', 'used'){$lock}"
        );
        $stmt->execute([$customerKey, $promotionId]);
        $row = $stmt->fetch() ?: [];

        return [
            'total' => (int) ($row['total'] ?? 0),
            'customer' => (int) ($row['customer_total'] ?? 0),
        ];
    }

    public function reserveUsage(int $orderId, int $promotionId, ?int $couponId, string $customerKey, int $discountAmountVnd): void
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO promotion_usages (order_id, promotion_id, coupon_id, customer_key, discount_amount, status)
             VALUES (?, ?, ?, ?, ?, 'reserved')"
        );
        $stmt->execute([$orderId, $promotionId, $couponId, $customerKey, max(0, $discountAmountVnd)]);

        if ($couponId !== null) {
            $inc = $this->pdo->prepare('UPDATE promotion_coupons SET used_count = used_count + 1 WHERE id = ?');
            $inc->execute([$couponId]);
        }
    }

    public function updateUsageStatus(int $orderId, string $status): void
    {
        if ($status === 'released') {
            $dec = $this->pdo->prepare(
                "UPDATE promotion_coupons c
                 JOIN promotion_usages u ON u.coupon_id = c.id
                 SET c.used_count = GREATEST(0, c.used_count - 1)
                 WHERE u.order_id = ? AND u.status = 'reserved'"
            );
            $dec->execute([$orderId]);
        }

        $stmt = $this->pdo->prepare("UPDATE promotion_usages SET status = ? WHERE order_id = ? AND status = 'reserved'");
        $stmt->execute([$status, $orderId]);
    }

    public function saveOrderSnapshot(int $orderId, PromotionResult $result): void
    {
        $snapshot = $result->toSnapshotArray();
        $stmt = $this->pdo->prepare(
            'INSERT INTO order_promotion_snapshots
                (order_id, promotion_id, coupon_code, voucher_type, discount_amount, shipping_discount_amount, snapshot_payload)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $orderId,
            $snapshot['promotion_id'],
            $snapshot['coupon_code'],
            $snapshot['voucher_type'],
            $snapshot['discount_amount_vnd'],
            $snapshot['shipping_discount_amount_vnd'],
            json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        ]);
    }

    public function findOrderSnapshots(int $orderId): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM order_promotion_snapshots WHERE order_id = ? ORDER BY id ASC');
        $stmt->execute([$orderId]);
        return $stmt->fetchAll();
    }

    public function listPromotions(string $search = '', string $status = ''): array
    {
        $sql = 'SELECT p.*, c.code AS coupon_code, c.max_uses, c.used_count, c.is_active AS coupon_active,
                       v.type AS voucher_type, v.config AS voucher_config, v.max_discount_amount
                FROM promotions p
                LEFT JOIN promotion_coupons c ON c.promotion_id = p.id
                LEFT JOIN promotion_vouchers v ON v.promotion_id = p.id
                WHERE (p.name LIKE ? OR COALESCE(c.code, \'\') LIKE ?)';
        $params = ["%{$search}%", "%{$search}%"];
        if (in_array($status, ['draft', 'active', 'paused', 'expired'], true)) {
            $sql .= ' AND p.status = ?';
            $params[] = $status;
        }
        $sql .= ' ORDER BY p.id DESC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function findPromotionDetails(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM promotions WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $promotion = $stmt->fetch();
        if (!$promotion) {
            return null;
        }

        $cStmt = $this->pdo->prepare('SELECT * FROM promotion_coupons WHERE promotion_id = ? ORDER BY id ASC LIMIT 1');
        $cStmt->execute([$id]);
        $coupon = $cStmt->fetch() ?: [];

        $vStmt = $this->pdo->prepare('SELECT * FROM promotion_vouchers WHERE promotion_id = ? LIMIT 1');
        $vStmt->execute([$id]);
        $voucher = $vStmt->fetch() ?: [];
        if (!empty($voucher['config'])) {
            $voucher['config_decoded'] = json_decode((string) $voucher['config'], true) ?: [];
        }

        $condStmt = $this->pdo->prepare('SELECT * FROM promotion_conditions WHERE promotion_id = ? ORDER BY id ASC');
        $condStmt->execute([$id]);
        $conditions = [];
        foreach ($condStmt->fetchAll() as $row) {
            $row['config_decoded'] = json_decode((string) ($row['config'] ?? '{}'), true) ?: [];
            $conditions[] = $row;
        }

        $histStmt = $this->pdo->prepare(
            'SELECT u.*, o.order_code FROM promotion_usages u JOIN orders o ON o.id = u.order_id WHERE u.promotion_id = ? ORDER BY u.id DESC'
        );
        $histStmt->execute([$id]);

        return [
            'promotion' => $promotion,
            'coupon' => $coupon,
            'voucher' => $voucher,
            'conditions' => $conditions,
            'history' => $histStmt->fetchAll(),
        ];
    }

    public function savePromotion(?int $id, array $promotionData, array $couponData, array $voucherData, array $conditionsData): int
    {
        return PdoTransaction::run($this->pdo, function () use ($id, $promotionData, $couponData, $voucherData, $conditionsData): int {
            if ($id === null) {
                $stmt = $this->pdo->prepare(
                    'INSERT INTO promotions (name, description, status, condition_operator, priority, starts_at, ends_at, is_public)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([
                    $promotionData['name'],
                    $promotionData['description'] ?? '',
                    $promotionData['status'],
                    $promotionData['condition_operator'],
                    (int) ($promotionData['priority'] ?? 0),
                    $promotionData['starts_at'] ?? null,
                    $promotionData['ends_at'] ?? null,
                    (int) ($promotionData['is_public'] ?? 1),
                ]);
                $promotionId = (int) $this->pdo->lastInsertId();
            } else {
                $stmt = $this->pdo->prepare(
                    'UPDATE promotions SET name = ?, description = ?, status = ?, condition_operator = ?, priority = ?, starts_at = ?, ends_at = ?, is_public = ? WHERE id = ?'
                );
                $stmt->execute([
                    $promotionData['name'],
                    $promotionData['description'] ?? '',
                    $promotionData['status'],
                    $promotionData['condition_operator'],
                    (int) ($promotionData['priority'] ?? 0),
                    $promotionData['starts_at'] ?? null,
                    $promotionData['ends_at'] ?? null,
                    (int) ($promotionData['is_public'] ?? 1),
                    $id,
                ]);
                $promotionId = $id;
            }

            // Upsert primary coupon
            $existingCoupon = $this->pdo->prepare('SELECT id FROM promotion_coupons WHERE promotion_id = ? ORDER BY id ASC LIMIT 1');
            $existingCoupon->execute([$promotionId]);
            $couponId = $existingCoupon->fetchColumn();
            if ($couponId) {
                $cStmt = $this->pdo->prepare('UPDATE promotion_coupons SET code = ?, max_uses = ?, is_active = ? WHERE id = ?');
                $cStmt->execute([$couponData['code'], $couponData['max_uses'] ?? null, (int) ($couponData['is_active'] ?? 1), (int) $couponId]);
            } else {
                $cStmt = $this->pdo->prepare('INSERT INTO promotion_coupons (promotion_id, code, max_uses, is_active) VALUES (?, ?, ?, ?)');
                $cStmt->execute([$promotionId, $couponData['code'], $couponData['max_uses'] ?? null, (int) ($couponData['is_active'] ?? 1)]);
            }

            // Upsert voucher strategy config
            $vJson = json_encode($voucherData['config'] ?? [], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            $vStmt = $this->pdo->prepare(
                'INSERT INTO promotion_vouchers (promotion_id, type, config, max_discount_amount)
                 VALUES (?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE type = VALUES(type), config = VALUES(config), max_discount_amount = VALUES(max_discount_amount)'
            );
            $vStmt->execute([$promotionId, $voucherData['type'], $vJson, $voucherData['max_discount_amount'] ?? null]);

            // Replace conditions
            $delCond = $this->pdo->prepare('DELETE FROM promotion_conditions WHERE promotion_id = ?');
            $delCond->execute([$promotionId]);
            $insCond = $this->pdo->prepare('INSERT INTO promotion_conditions (promotion_id, type, config) VALUES (?, ?, ?)');
            foreach ($conditionsData as $cond) {
                $insCond->execute([
                    $promotionId,
                    $cond['type'],
                    json_encode($cond['config'] ?? [], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                ]);
            }

            return $promotionId;
        });
    }

    public function listPublicPromotions(string $ownerHash = '', bool $savedOnly = false): array
    {
        $sql = "SELECT p.*, c.code AS coupon_code, c.max_uses, c.used_count,
                       v.type AS voucher_type, v.config AS voucher_config, v.max_discount_amount,
                       (s.promotion_id IS NOT NULL) AS saved
                FROM promotions p
                JOIN promotion_coupons c ON c.promotion_id = p.id AND c.is_active = 1
                JOIN promotion_vouchers v ON v.promotion_id = p.id
                LEFT JOIN promotion_saved_vouchers s ON s.promotion_id = p.id AND s.owner_hash = ?
                WHERE p.is_public = 1 AND p.status = 'active'
                  AND (p.starts_at IS NULL OR p.starts_at <= CURRENT_TIMESTAMP)
                  AND (p.ends_at IS NULL OR p.ends_at > CURRENT_TIMESTAMP)
                  AND (c.max_uses IS NULL OR c.used_count < c.max_uses)";
        if ($savedOnly) {
            $sql .= ' AND s.promotion_id IS NOT NULL';
        }
        $sql .= ' ORDER BY saved DESC, p.priority DESC, p.id DESC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$ownerHash]);
        return $stmt->fetchAll();
    }

    public function saveToWallet(string $ownerHash, int $promotionId): void
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO promotion_saved_vouchers (owner_hash, promotion_id)
             SELECT ?, p.id FROM promotions p
             JOIN promotion_coupons c ON c.promotion_id = p.id AND c.is_active = 1
             WHERE p.id = ? AND p.is_public = 1 AND p.status = 'active'
               AND (p.starts_at IS NULL OR p.starts_at <= CURRENT_TIMESTAMP)
               AND (p.ends_at IS NULL OR p.ends_at > CURRENT_TIMESTAMP)
               AND (c.max_uses IS NULL OR c.used_count < c.max_uses)
             ON DUPLICATE KEY UPDATE owner_hash = promotion_saved_vouchers.owner_hash"
        );
        $stmt->execute([$ownerHash, $promotionId]);
    }

    public function loadScopeOptions(): array
    {
        $productRows = $this->pdo->query(
            "SELECT g.id,
                    COALESCE(MAX(CASE WHEN p.language_code='vi' THEN p.name END), MIN(p.name), 'Sản phẩm') AS name,
                    COALESCE(NULLIF(g.image, ''), MAX(p.image), '') AS image
             FROM product_groups g
             LEFT JOIN products p ON p.group_id = g.id
             GROUP BY g.id, g.image
             ORDER BY name ASC"
        )->fetchAll();

        $productGroups = [];
        $productImages = [];
        foreach ($productRows as $row) {
            $gid = (int) $row['id'];
            $productGroups[$gid] = (string) $row['name'];
            $img = trim((string) ($row['image'] ?? ''));
            $productImages[$gid] = $img !== '' ? seo_absolute_url($img) : '';
        }

        return [
            'category' => $this->pdo->query(
                "SELECT g.id, COALESCE(MAX(CASE WHEN c.language_code='vi' THEN c.name END), MIN(c.name), 'Danh mục')
                 FROM category_groups g LEFT JOIN categories c ON c.group_id = g.id GROUP BY g.id ORDER BY 2"
            )->fetchAll(PDO::FETCH_KEY_PAIR),
            'product_group' => $productGroups,
            'product_group_images' => $productImages,
        ];
    }

    public function getCategoryGroupMap(array $productGroupIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $productGroupIds), static fn(int $id): bool => $id > 0)));
        if ($ids === []) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->pdo->prepare("SELECT product_group_id, category_group_id FROM product_group_categories WHERE product_group_id IN ($placeholders)");
        $stmt->execute($ids);
        $map = [];
        foreach ($stmt->fetchAll() as $row) {
            $pgId = (int) $row['product_group_id'];
            $map[$pgId][] = (int) $row['category_group_id'];
        }
        return $map;
    }
}
