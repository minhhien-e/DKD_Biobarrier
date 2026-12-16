<?php

final class OrderContext
{
    /**
     * @param OrderContextItem[] $items
     * @param array{total?: int, customer?: int} $usageCounts
     */
    public function __construct(
        public readonly array $items,
        public readonly int $shippingFeeVnd = 0,
        public readonly string $customerKey = '',
        public readonly string $customerSegment = 'guest',
        public readonly bool $isFirstOrder = false,
        public readonly ?DateTimeImmutable $evaluatedAt = null,
        public readonly array $usageCounts = []
    ) {}

    public function subtotalVnd(): int
    {
        $sum = 0;
        foreach ($this->items as $item) {
            $sum += $item->lineTotalVnd();
        }
        return $sum;
    }

    public function totalQuantity(): int
    {
        $qty = 0;
        foreach ($this->items as $item) {
            $qty += $item->quantity;
        }
        return $qty;
    }

    public function now(): DateTimeImmutable
    {
        return $this->evaluatedAt ?? new DateTimeImmutable('now');
    }

    /**
     * @param array{total?: int, customer?: int} $usageCounts
     */
    public function withUsageCounts(array $usageCounts): self
    {
        return new self(
            items: $this->items,
            shippingFeeVnd: $this->shippingFeeVnd,
            customerKey: $this->customerKey,
            customerSegment: $this->customerSegment,
            isFirstOrder: $this->isFirstOrder,
            evaluatedAt: $this->evaluatedAt,
            usageCounts: $usageCounts
        );
    }
}
