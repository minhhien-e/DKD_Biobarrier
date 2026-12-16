<?php

interface OrderRepositoryInterface
{
    public function lockOrder(int $id): void;

    /**
     * @param array<string, mixed> $orderData
     * @param array<int, array<string, mixed>> $itemRows
     */
    public function createOrder(array $orderData, array $itemRows): int;

    public function findById(int $id): ?Order;

    public function findByCode(string $orderCode): ?Order;

    /** @param string[] $codes @return Order[] */
    public function findByCodes(array $codes): array;

    /** @return Order[] */
    public function findByPhone(string $phone): array;

    public function findByIdempotencyKey(string $key): ?Order;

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
    ): array;

    public function updateStatus(int $id, OrderStatus $status): bool;

    public function updateShippingAddress(int $id, string $adminAddress, string $detailAddress): bool;

    public function deductVariantStock(int $variantGroupId, int $quantity): bool;

    public function restoreVariantStock(int $variantGroupId, int $quantity): void;

    public function markStockRestored(int $orderId): bool;

    public function markAdminDelivered(int $orderId): void;

    public function markCustomerReceived(int $orderId): void;

    public function addStatusHistory(int $orderId, ?string $fromStatus, string $toStatus, string $note = '', string $changedBy = 'system'): void;
}
