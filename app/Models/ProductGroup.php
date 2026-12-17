<?php

final readonly class ProductGroup
{
    /**
     * @param string[] $gallery
     * @param list<string> $badges
     * @param int[] $categoryGroupIds
     */
    public function __construct(
        public ?int $id = null,
        public string $sku = '',
        public float $price = 0,
        public bool $isActive = true,
        public int $sortOrder = 0,
        public string $image = '',
        public array $gallery = [],
        public array $badges = [],
        public array $categoryGroupIds = [],
        public int $stockQuantity = 0,
        public float $defaultPrice = 0,
        public int $defaultDiscountPercent = 0,
        public array $attributeKeyOrder = [],
        public array $attributeValueOrder = []
    ) {
    }
}
