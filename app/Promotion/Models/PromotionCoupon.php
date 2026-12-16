<?php

final class PromotionCoupon
{
    public function __construct(
        public readonly ?int $id,
        public readonly int $promotionId,
        public readonly string $code,
        public readonly ?int $maxUses = null,
        public readonly int $usedCount = 0,
        public readonly bool $isActive = true
    ) {}
}
