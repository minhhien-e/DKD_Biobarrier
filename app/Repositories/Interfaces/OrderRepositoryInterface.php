<?php

interface OrderRepositoryInterface
{
    /**
     * @param array<string, mixed> $orderData
     * @param array<int, array<string, mixed>> $itemRows
     */
    public function createOrder(array $orderData, array $itemRows): int;

    public function findById(int $id, string $language = RequestLanguage::DEFAULT): ?Order;

    public function findByCode(string $orderCode, string $language = RequestLanguage::DEFAULT): ?Order;

    /** @return Order[] */
    public function search(
        string $term = '',
        string $language = RequestLanguage::DEFAULT,
        ?string $status = null,
        ?string $dateFrom = null,
        ?string $dateTo = null
    ): array;

    public function updateStatus(int $id, string $status): bool;

    public function deductVariantStock(int $variantGroupId, int $quantity): bool;
}
