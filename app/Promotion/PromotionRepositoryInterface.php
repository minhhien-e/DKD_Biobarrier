<?php

interface PromotionRepositoryInterface
{
    /**
     * @return array{coupon: PromotionCoupon, promotion: Promotion}|null
     */
    public function findByCouponCode(string $code, bool $forUpdate = false): ?array;

    /**
     * @return array{total: int, customer: int}
     */
    public function getUsageCounts(int $promotionId, string $customerKey, bool $forUpdate = false): array;

    public function reserveUsage(int $orderId, int $promotionId, ?int $couponId, string $customerKey, int $discountAmountVnd): void;

    public function updateUsageStatus(int $orderId, string $status): void;

    public function saveOrderSnapshot(int $orderId, PromotionResult $result): void;

    /**
     * @return array<int, array<string, mixed>>
     */
    public function findOrderSnapshots(int $orderId): array;

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listPromotions(string $search = '', string $status = ''): array;

    /**
     * @return array<string, mixed>|null
     */
    public function findPromotionDetails(int $id): ?array;

    /**
     * @param array<string, mixed> $promotionData
     * @param array<string, mixed> $couponData
     * @param array<string, mixed> $voucherData
     * @param array<int, array{type: string, config: array<string, mixed>}> $conditionsData
     */
    public function savePromotion(?int $id, array $promotionData, array $couponData, array $voucherData, array $conditionsData): int;

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listPublicPromotions(string $ownerHash = '', bool $savedOnly = false): array;

    public function saveToWallet(string $ownerHash, int $promotionId): void;

    /**
     * @return array{category: array<int, string>, product_group: array<int, string>}
     */
    public function loadScopeOptions(): array;

    /**
     * @param int[] $productGroupIds
     * @return array<int, int[]> Map of product_group_id => category_group_ids
     */
    public function getCategoryGroupMap(array $productGroupIds): array;
}
