<?php

interface OrderServiceInterface
{
    /** @param array<string, mixed> $customerInput */
    public function createFromCart(string $cartToken, array $customerInput, string $checkoutLanguage = RequestLanguage::DEFAULT): Order;

    /** @param array<string, mixed> $customerInput */
    public function createDirectOrder(int $productGroupId, ?int $variantGroupId, int $quantity, array $customerInput, string $checkoutLanguage = RequestLanguage::DEFAULT): Order;

    public function getOrder(int $id, string $language = RequestLanguage::DEFAULT): Order;

    public function getOrderByCode(string $orderCode, string $language = RequestLanguage::DEFAULT): Order;

    /** @return Order[] */
    public function searchOrders(
        string $term = '',
        string $language = RequestLanguage::DEFAULT,
        ?string $status = null,
        ?string $dateFrom = null,
        ?string $dateTo = null
    ): array;

    public function updateStatus(int $id, string $status): bool;
}
