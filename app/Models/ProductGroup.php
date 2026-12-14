<?php

final readonly class ProductGroup
{
    public function __construct(
        public ?int $id = null,
        public string $sku = '',
        public float $price = 0,
        public bool $isActive = true
    ) {
    }
}
