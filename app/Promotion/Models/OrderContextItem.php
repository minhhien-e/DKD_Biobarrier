<?php

final class OrderContextItem
{
    /**
     * @param int[] $categoryGroupIds
     */
    public function __construct(
        public readonly int $productGroupId,
        public readonly int $variantGroupId,
        public readonly string $sku,
        public readonly string $name,
        public readonly int $unitPriceVnd,
        public readonly int $quantity,
        public readonly array $categoryGroupIds = [],
        public readonly int $index = 0
    ) {}

    public function lineTotalVnd(): int
    {
        return max(0, $this->unitPriceVnd * $this->quantity);
    }
}
