<?php

final readonly class ProductVariantGroup
{
    public function __construct(
        public ?int $id = null,
        public int $productGroupId = 0,
        public string $sku = '',
        public int $stockQuantity = 0,
        public int $discountPercent = 0,
        public bool $isActive = true,
        public int $sortOrder = 0
    ) {
    }
}
