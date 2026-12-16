<?php

class OrderItem extends BaseEntity
{
    /** @var array<string, string> */
    public array $variantAttributes;
    /** @var array<string, array{name?: string, variant_attributes?: array<string, string>}> */
    public array $translations;

    /**
     * @param array<string, mixed> $variantAttributes
     * @param array<string, mixed> $translations
     */
    public function __construct(
        ?int $id = null,
        public int $orderId = 0,
        public int $lineNumber = 1,
        public int $productGroupId = 0,
        public ?int $variantGroupId = null,
        public string $productName = '',
        public string $productSku = '',
        public string $productImage = '',
        array $variantAttributes = [],
        array $translations = [],
        public float $unitPrice = 0,
        public int $discountPercent = 0,
        public float $finalUnitPrice = 0,
        public int $quantity = 1,
        public float $lineTotal = 0,
        public ?float $voucherDiscountAmount = null
    ) {
        parent::__construct($id);
        $this->variantAttributes = self::cleanMap($variantAttributes);
        $this->translations = is_array($translations) ? $translations : [];
    }

    public function getLocalizedName(?string $language = null): string
    {
        $lang = strtolower(trim((string) $language));
        if ($lang !== '' && !empty($this->translations[$lang]['name'])) {
            return (string) $this->translations[$lang]['name'];
        }
        if (!empty($this->translations[RequestLanguage::DEFAULT]['name'])) {
            return (string) $this->translations[RequestLanguage::DEFAULT]['name'];
        }
        return $this->productName;
    }

    /** @return array<string, string> */
    public function getLocalizedVariantAttributes(?string $language = null): array
    {
        $lang = strtolower(trim((string) $language));
        if ($lang !== '' && !empty($this->translations[$lang]['variant_attributes']) && is_array($this->translations[$lang]['variant_attributes'])) {
            return self::cleanMap($this->translations[$lang]['variant_attributes']);
        }
        if (!empty($this->translations[RequestLanguage::DEFAULT]['variant_attributes']) && is_array($this->translations[RequestLanguage::DEFAULT]['variant_attributes'])) {
            return self::cleanMap($this->translations[RequestLanguage::DEFAULT]['variant_attributes']);
        }
        return $this->variantAttributes;
    }

    public function getVariantLabel(?string $language = null): string
    {
        return implode(' / ', array_values($this->getLocalizedVariantAttributes($language)));
    }

    public function getFormattedUnitPrice(?string $language = null): string
    {
        return CurrencyConverter::formatFromVnd($this->unitPrice, $language ?? RequestLanguage::DEFAULT);
    }

    public function getFormattedFinalUnitPrice(?string $language = null): string
    {
        return CurrencyConverter::formatFromVnd($this->finalUnitPrice, $language ?? RequestLanguage::DEFAULT);
    }

    public function getFormattedLineTotal(?string $language = null): string
    {
        return CurrencyConverter::formatFromVnd($this->lineTotal, $language ?? RequestLanguage::DEFAULT);
    }

    public function getFormattedVndUnitPrice(): string
    {
        return CurrencyConverter::formatVnd($this->unitPrice);
    }

    public function getFormattedVndFinalUnitPrice(): string
    {
        return CurrencyConverter::formatVnd($this->finalUnitPrice);
    }

    public function getFormattedVndLineTotal(): string
    {
        return CurrencyConverter::formatVnd($this->lineTotal);
    }

    /** @param array<string, mixed> $map @return array<string, string> */
    private static function cleanMap(array $map): array
    {
        $clean = [];
        foreach ($map as $key => $value) {
            $k = trim((string) $key);
            $v = trim((string) $value);
            if ($k !== '' && $v !== '') {
                $clean[$k] = $v;
            }
        }
        return $clean;
    }
}
