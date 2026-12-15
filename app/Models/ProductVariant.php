<?php

class ProductVariant extends BaseEntity
{
    use HasLanguage;

    public readonly ProductVariantGroup $group;
    /** @var array<string, string> */
    public array $attributes;

    /** @param array<string, mixed> $attributes */
    public function __construct(
        ?int $id = null,
        public int $variantGroupId = 0,
        string $languageCode = RequestLanguage::DEFAULT,
        array $attributes = [],
        public float $price = 0,
        ?ProductVariantGroup $group = null
    ) {
        parent::__construct($id);
        $this->languageCode = $languageCode;
        $clean = [];
        foreach ($attributes as $key => $value) {
            $k = trim((string) $key);
            $v = trim((string) $value);
            if ($k !== '' && $v !== '') {
                $clean[$k] = $v;
            }
        }
        $this->attributes = $clean;
        $this->group = $group ?? new ProductVariantGroup(id: $variantGroupId > 0 ? $variantGroupId : null, price: $price);
        if ($this->price <= 0 && $this->group->price > 0) {
            $this->price = $this->group->price;
        }
    }

    public function getAttribute(string $key, string $default = ''): string
    {
        return $this->attributes[$key] ?? $default;
    }

    public function getVolume(): string
    {
        if (isset($this->attributes['Dung tích'])) {
            return $this->attributes['Dung tích'];
        }
        if (isset($this->attributes['volume'])) {
            return $this->attributes['volume'];
        }
        $first = reset($this->attributes);
        return is_string($first) ? $first : '';
    }

    public function getDisplayLabel(): string
    {
        return implode(' / ', array_values($this->attributes));
    }

    public function hasDiscount(): bool
    {
        return $this->group->discountPercent > 0 && $this->price > 0;
    }

    public function getDiscountedPrice(): float
    {
        $basePrice = $this->price > 0 ? $this->price : $this->group->price;
        $percent = min(100, max(0, $this->group->discountPercent));
        if ($percent <= 0 || $basePrice <= 0) {
            return round($basePrice);
        }

        return round($basePrice * (100 - $percent) / 100);
    }

    public function getFormattedPrice(): string
    {
        $basePrice = $this->price > 0 ? $this->price : $this->group->price;
        return CurrencyConverter::formatFromVnd($basePrice, $this->languageCode);
    }

    public function getFormattedDiscountedPrice(): string
    {
        return CurrencyConverter::formatFromVnd($this->getDiscountedPrice(), $this->languageCode);
    }
}
