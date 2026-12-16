<?php

class Order extends BaseEntity
{
    /** @var OrderItem[] */
    public array $items = [];
    /** @var array<int, array{id: int, from_status: ?string, to_status: string, note: string, changed_by: string, created_at: string}> */
    public array $statusHistories = [];

    /**
     * @param OrderItem[] $items
     * @param array<int, array{id: int, from_status: ?string, to_status: string, note: string, changed_by: string, created_at: string}> $statusHistories
     */
    public function __construct(
        ?int $id = null,
        public string $orderCode = '',
        public ?string $idempotencyKey = null,
        public string $customerName = '',
        public string $customerPhoneCountry = '+84',
        public string $customerPhone = '',
        public string $customerEmail = '',
        public string $shippingAdminAddress = '',
        public string $shippingAddress = '',
        public string $note = '',
        public string $languageCode = RequestLanguage::DEFAULT,
        public float $totalAmount = 0,
        public OrderStatus $status = OrderStatus::Pending,
        public bool $stockRestored = false,
        public string $createdAt = '',
        array $items = [],
        array $statusHistories = [],
        public float $subtotal = 0,
        public float $shippingFee = 0,
        public array $voucher = [],
        public array $voucherSnapshots = [],
        public ?int $customerId = null,
        public ?string $adminDeliveredAt = null,
        public ?string $customerReceivedAt = null
    ) {
        parent::__construct($id);
        $this->items = $items;
        $this->statusHistories = $statusHistories;
    }

    public function getFullAddress(): string
    {
        $adminParts = array_reverse(array_values(array_filter(
            array_map('trim', explode(',', $this->shippingAdminAddress)),
            static fn(string $v): bool => $v !== ''
        )));
        $parts = array_filter([trim($this->shippingAddress), ...$adminParts], static fn(string $v): bool => $v !== '');
        return implode(', ', $parts);
    }

    public function canEditAddress(): bool
    {
        return in_array($this->status, [OrderStatus::Pending, OrderStatus::Confirmed], true);
    }

    public function isAdminDelivered(): bool
    {
        return $this->adminDeliveredAt !== null && $this->adminDeliveredAt !== '';
    }

    public function isCustomerReceived(): bool
    {
        return $this->customerReceivedAt !== null && $this->customerReceivedAt !== '';
    }

    public function canCustomerConfirmReceived(): bool
    {
        return $this->status === OrderStatus::Shipping && !$this->isCustomerReceived();
    }

    public function getFullPhone(): string
    {
        return trim($this->customerPhoneCountry . ' ' . $this->customerPhone);
    }

    public function getTotalQuantity(): int
    {
        $qty = 0;
        foreach ($this->items as $item) {
            $qty += $item->quantity;
        }
        return $qty;
    }

    public function getTotalAmount(): float
    {
        if ($this->totalAmount > 0 || isset($this->voucher['voucher_id'])) {
            return $this->totalAmount;
        }
        $total = 0.0;
        foreach ($this->items as $item) {
            $total += $item->lineTotal;
        }
        return $total;
    }

    public function getFormattedVndTotal(): string
    {
        return CurrencyConverter::formatVnd($this->getTotalAmount());
    }

    public function getFormattedTotal(?string $language = null): string
    {
        return CurrencyConverter::formatFromVnd($this->getTotalAmount(), $language ?? $this->languageCode);
    }

    public function getFormattedReferenceTotal(?string $language = null): ?string
    {
        $lang = $language ?? $this->languageCode;
        if (CurrencyConverter::isBaseLanguage($lang)) {
            return null;
        }
        return CurrencyConverter::formatFromVnd($this->getTotalAmount(), $lang);
    }
}
