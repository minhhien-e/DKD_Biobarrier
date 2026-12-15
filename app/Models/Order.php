<?php

class Order extends BaseEntity
{
    /** @var OrderItem[] */
    public array $items = [];

    /** @param OrderItem[] $items */
    public function __construct(
        ?int $id = null,
        public string $orderCode = '',
        public string $customerName = '',
        public string $customerPhoneCountry = '+84',
        public string $customerPhone = '',
        public string $customerEmail = '',
        public string $shippingAddress = '',
        public string $note = '',
        public OrderStatus $status = OrderStatus::Pending,
        public string $createdAt = '',
        array $items = []
    ) {
        parent::__construct($id);
        $this->items = $items;
    }

    public function getFullPhone(): string
    {
        return trim($this->customerPhoneCountry . ' ' . $this->customerPhone);
    }

    public function getTotalAmount(): float
    {
        $total = 0.0;
        foreach ($this->items as $item) {
            $total += $item->lineTotal;
        }
        return $total;
    }

    public function getFormattedTotal(?string $language = null): string
    {
        $lang = $language ?? ($this->items[0]->languageCode ?? RequestLanguage::DEFAULT);
        return Currency::format($this->getTotalAmount(), $lang);
    }
}
