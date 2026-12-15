<?php

class CartItem extends BaseEntity
{
    public function __construct(
        ?int $id = null,
        public string $cartToken = '',
        public int $productGroupId = 0,
        public ?int $variantGroupId = null,
        public int $quantity = 1,
        public ?Product $product = null,
        public ?ProductVariant $variant = null
    ) {
        parent::__construct($id);
    }

    public function getUnitPrice(): float
    {
        if ($this->variant !== null && $this->variant->price > 0) {
            return $this->variant->getDiscountedPrice();
        }

        return $this->product?->price ?? 0.0;
    }

    public function getLineTotal(): float
    {
        return $this->getUnitPrice() * $this->quantity;
    }

    public function getStockQuantity(): int
    {
        if ($this->variant !== null) {
            return $this->variant->group->stockQuantity;
        }

        return $this->product?->group->stockQuantity ?? 0;
    }

    public function getFormattedUnitPrice(?string $language = null): string
    {
        return CurrencyConverter::formatFromVnd($this->getUnitPrice(), $language ?? $this->product?->languageCode);
    }

    public function getFormattedLineTotal(?string $language = null): string
    {
        return CurrencyConverter::formatFromVnd($this->getLineTotal(), $language ?? $this->product?->languageCode);
    }
}
