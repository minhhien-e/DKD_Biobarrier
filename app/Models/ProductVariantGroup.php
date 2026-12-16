<?php

final readonly class ProductVariantGroup
{
    public function __construct(
        public ?int $id = null,
        public int $productGroupId = 0,
        public string $sku = '',
        public float $price = 0,
        public int $stockQuantity = 0,
        public int $discountPercent = 0,
        public bool $isActive = true,
        public int $sortOrder = 0,
        public ?array $attributeIds = null,
        public string $image = '',
        public ?float $ownPrice = null,
        public ?int $ownDiscountPercent = null
    ) {
    }
}
