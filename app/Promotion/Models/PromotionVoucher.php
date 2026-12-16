<?php

final class PromotionVoucher
{
    public function __construct(
        public readonly ?int $id,
        public readonly string $type,
        public readonly array $config = [],
        public readonly ?int $maxDiscountAmount = null
    ) {}
}
