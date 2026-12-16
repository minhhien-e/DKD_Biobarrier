<?php

final class DiscountResult
{
    /**
     * @param int[] $eligibleItemIndices
     * @param array<int, int> $itemAllocations Map of item index => allocated discount in VND
     * @param array<string, mixed> $breakdown
     */
    public function __construct(
        public readonly int $discountAmountVnd,
        public readonly int $shippingDiscountAmountVnd = 0,
        public readonly array $eligibleItemIndices = [],
        public readonly array $itemAllocations = [],
        public readonly array $breakdown = []
    ) {}

    public function totalDiscountVnd(): int
    {
        return $this->discountAmountVnd + $this->shippingDiscountAmountVnd;
    }
}
