<?php

/**
 * Flyweight bất biến đại diện cho một nhóm thuộc tính (attribute_groups.id)
 * cùng cặp key/value và các bản dịch hiện có.
 *
 * Được chia sẻ qua AttributeRegistry, không clone cho từng Product/Variant.
 */
final class AttributeItem
{
    /**
     * @param array<string, array{key: string, value: string}> $translations
     */
    public function __construct(
        public readonly int $id,
        public readonly string $key,
        public readonly string $value,
        public readonly string $normalizedKey,
        public readonly string $normalizedValue,
        public readonly string $languageCode,
        public readonly array $translations = []
    ) {
    }

    /**
     * Lấy cặp key/value theo ngôn ngữ ưu tiên (fallback sang ngôn ngữ mặc định / bất kỳ).
     *
     * @return array{key: string, value: string}
     */
    public function pairForLanguage(string $languageCode): array
    {
        if (isset($this->translations[$languageCode])) {
            return $this->translations[$languageCode];
        }
        if (isset($this->translations[RequestLanguage::DEFAULT])) {
            return $this->translations[RequestLanguage::DEFAULT];
        }
        if ($this->translations !== []) {
            $first = reset($this->translations);
            if (is_array($first)) {
                return $first;
            }
        }

        return ['key' => $this->key, 'value' => $this->value];
    }
}
