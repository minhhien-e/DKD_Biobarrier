<?php

class OrderItem extends BaseEntity
{
    use HasLanguage;

    /** @var array<string, string> */
    public array $variantAttributes;

    /** @param array<string, mixed> $variantAttributes */
    public function __construct(
        ?int $id = null,
        public int $orderId = 0,
        public int $lineNumber = 1,
        public int $productGroupId = 0,
        public ?int $variantGroupId = null,
        string $languageCode = RequestLanguage::DEFAULT,
        public string $productName = '',
        public string $productSku = '',
        public string $productImage = '',
        array $variantAttributes = [],
        public float $unitPrice = 0,
        public int $discountPercent = 0,
        public float $finalUnitPrice = 0,
        public string $currencyCode = 'VND',
        public int $quantity = 1,
        public float $lineTotal = 0
    ) {
        parent::__construct($id);
        $this->languageCode = $languageCode;
        $clean = [];
        foreach ($variantAttributes as $key => $value) {
            $k = trim((string) $key);
            $v = trim((string) $value);
            if ($k !== '' && $v !== '') {
                $clean[$k] = $v;
            }
        }
        $this->variantAttributes = $clean;
    }

    public function getVariantLabel(): string
    {
        return implode(' / ', array_values($this->variantAttributes));
    }

    public function getFormattedUnitPrice(): string
    {
        return Currency::format($this->unitPrice, $this->languageCode);
    }

    public function getFormattedFinalUnitPrice(): string
    {
        return Currency::format($this->finalUnitPrice, $this->languageCode);
    }

    public function getFormattedLineTotal(): string
    {
        return Currency::format($this->lineTotal, $this->languageCode);
    }
}
