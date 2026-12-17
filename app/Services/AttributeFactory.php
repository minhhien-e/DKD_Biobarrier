<?php

/**
 * Chịu trách nhiệm tìm hoặc tự động tạo Attribute, tái sử dụng ID hiện có
 * và đảm bảo không trùng key trong cùng một Product Variant.
 */
final class AttributeFactory
{
    public function __construct(
        private AttributeRepository $repository,
        private AttributeRegistry $registry
    ) {
    }

    /**
     * Tìm Attribute theo cặp (key, value) đã chuẩn hóa; nếu chưa có thì tự động tạo mới.
     */
    public function findOrCreate(
        string $key,
        string $value,
        string $languageCode = RequestLanguage::DEFAULT
    ): AttributeItem {
        $cleanKey = AttributeRegistry::cleanDisplay($key);
        $cleanValue = AttributeRegistry::cleanDisplay($value);

        if ($cleanKey === '' || $cleanValue === '') {
            throw new ValidationException('Thuộc tính cần có đầy đủ cả Tên (Key) và Giá trị (Value).');
        }
        if (mb_strlen($cleanKey, 'UTF-8') > 120 || mb_strlen($cleanValue, 'UTF-8') > 255) {
            throw new ValidationException('Tên hoặc giá trị thuộc tính vượt quá độ dài cho phép.');
        }

        // 1. Tra cứu nhanh trên runtime registry (0 DB query)
        $existing = $this->registry->findByKeyValue($cleanKey, $cleanValue);
        if ($existing !== null) {
            return $existing;
        }

        // 2. Chưa có trong cache -> tìm hoặc tạo an toàn đồng thời trong DB
        $normalizedKey = AttributeRegistry::normalize($cleanKey);
        $normalizedValue = AttributeRegistry::normalize($cleanValue);

        $record = $this->repository->findOrCreateByPair(
            $cleanKey,
            $cleanValue,
            $normalizedKey,
            $normalizedValue,
            $languageCode
        );

        $item = new AttributeItem(
            id: $record['id'],
            key: $record['key'],
            value: $record['value'],
            normalizedKey: AttributeRegistry::normalize($record['key']),
            normalizedValue: AttributeRegistry::normalize($record['value']),
            languageCode: $record['language_code'],
            translations: [
                $record['language_code'] => [
                    'key' => $record['key'],
                    'value' => $record['value'],
                ],
            ]
        );

        $this->registry->register($item);

        return $item;
    }

    /**
     * Chuẩn hóa tập thuộc tính của 1 Variant từ cả attribute_ids (có sẵn) lẫn cặp key-value (tự động tạo).
     *
     * Hỗ trợ 2 định dạng cặp key-value:
     * - Danh sách: [['key' => 'Màu', 'value' => 'Đỏ'], ...]
     * - Map:       ['Màu' => 'Đỏ', 'Dung tích' => '50ml']
     *
     * @param mixed $rawIds
     * @param mixed $rawPairs
     * @return list<int>
     */
    public function resolveSelection(
        mixed $rawIds,
        mixed $rawPairs = [],
        string $languageCode = RequestLanguage::DEFAULT
    ): array {
        $resolvedIds = [];
        $seenKeys = [];

        // 1. Xử lý danh sách attribute_ids đã chọn (tương thích hoàn toàn luồng cũ)
        if (is_array($rawIds)) {
            $uniqueIds = array_values(array_unique(array_filter(
                array_map('intval', $rawIds),
                static fn(int $id): bool => $id > 0
            )));

            foreach ($uniqueIds as $id) {
                $item = $this->registry->getById($id);
                if ($item === null) {
                    throw new ValidationException('Thuộc tính không tồn tại.');
                }
                $this->assertUniqueKeyInVariant($item, $seenKeys);
                $resolvedIds[$item->id] = $item->id;
            }
        }

        // 2. Xử lý danh sách cặp key - value (tự động tìm hoặc tạo)
        foreach ($this->extractPairs($rawPairs) as $pair) {
            $item = $this->findOrCreate($pair['key'], $pair['value'], $languageCode);
            if (isset($resolvedIds[$item->id])) {
                continue;
            }
            $this->assertUniqueKeyInVariant($item, $seenKeys);
            $resolvedIds[$item->id] = $item->id;
        }

        return array_values($resolvedIds);
    }

    /**
     * @param array<string, int> $seenKeys
     */
    private function assertUniqueKeyInVariant(AttributeItem $item, array &$seenKeys): void
    {
        if ($item->normalizedKey === '') {
            return;
        }
        if (isset($seenKeys[$item->normalizedKey])) {
            throw new ValidationException(
                'Mỗi biến thể chỉ được chọn 1 giá trị cho cùng một thuộc tính (' . $item->key . ').'
            );
        }
        $seenKeys[$item->normalizedKey] = $item->id;
    }

    /**
     * @return list<array{key: string, value: string}>
     */
    private function extractPairs(mixed $rawPairs): array
    {
        if (!is_array($rawPairs) || $rawPairs === []) {
            return [];
        }

        $pairs = [];
        foreach ($rawPairs as $k => $v) {
            if (is_array($v) && (array_key_exists('key', $v) || array_key_exists('value', $v))) {
                $key = trim((string) ($v['key'] ?? ''));
                $value = trim((string) ($v['value'] ?? ''));
                if ($key === '' && $value === '') {
                    continue;
                }
                $pairs[] = ['key' => $key, 'value' => $value];
            } elseif (is_string($k) && (is_string($v) || is_numeric($v))) {
                $key = trim($k);
                $value = trim((string) $v);
                if ($key === '' && $value === '') {
                    continue;
                }
                $pairs[] = ['key' => $key, 'value' => $value];
            }
        }

        return $pairs;
    }
}
