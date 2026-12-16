<?php

interface OrderServiceInterface
{
    /** @param array<string, mixed> $customerInput */
    public function createFromCart(
        string $cartToken,
        array $customerInput,
        string $checkoutLanguage = RequestLanguage::DEFAULT,
        ?string $idempotencyKey = null
    ): Order;

    /** @param array<string, mixed> $customerInput */
    public function createDirectOrder(
        int $productGroupId,
        ?int $variantGroupId,
        int $quantity,
        array $customerInput,
        string $checkoutLanguage = RequestLanguage::DEFAULT,
        ?string $idempotencyKey = null,
        string $walletToken = ''
    ): Order;

    public function getOrder(int $id): Order;

    public function getOrderByCode(string $orderCode): Order;

    /** @param string[] $codes @return Order[] */
    public function getOrdersByCodes(array $codes): array;

    /** @return Order[] */
    public function findOrdersByPhone(string $phone): array;

    /**
     * @return array{items: Order[], total: int, page: int, perPage: int, totalPages: int}
     */
    public function searchOrdersPaginated(
        string $term = '',
        ?string $status = null,
        ?string $dateFrom = null,
        ?string $dateTo = null,
        int $page = 1,
        int $perPage = 15,
        ?int $customerId = null
    ): array;

    public function payment(int $id): ?array;
    public function changePayment(int $id, string $next, ?string $reference): void;

    public function transitionStatus(int $id, string $nextStatus, string $note = '', string $changedBy = 'admin'): Order;

    public function confirmCustomerReceived(int $id, string $note = ''): Order;

    public function updateShippingAddress(int $id, string $adminAddress, string $detailAddress, string $changedBy = 'customer'): Order;
}
