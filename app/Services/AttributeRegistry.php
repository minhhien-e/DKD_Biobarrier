<?php

/**
 * Quản lý Attribute runtime theo mô hình Flyweight + in-memory cache.
 *
 * - attributesById: tra cứu O(1) theo attribute_groups.id
 * - attributesByKey: tự gom nhóm runtime theo normalized key (không cần bảng Attribute Group mới)
 * - lookupByKeyValue: tra cứu O(1) theo (normalizedKey, normalizedValue)
 * - Chia sẻ chung instance bất biến (AttributeItem) giữa mọi Product/Variant trong vòng đời request.
 */
final class AttributeRegistry
{
    private bool $loaded = false;

    /** @var array<int, AttributeItem> */
    private array $attributesById = [];

    /** @var array<string, array<int, AttributeItem>> */
    private array $attributesByKey = [];

    /** @var array<string, AttributeItem> */
    private array $lookupByKeyValue = [];

    /** @var array<int, array{id: int, items: array<string, array{key: string, value: string}>}> */
    private array $catalogCache = [];

    public function __construct(private AttributeRepository $repository)
    {
    }

    /**
     * Chuẩn hóa chuỗi để so sánh / tra cứu: Unicode NFC, gom khoảng trắng, chữ thường.
     */
    public static function normalize(string $text): string
    {
        $clean = self::cleanDisplay($text);
        return mb_strtolower($clean, 'UTF-8');
    }

    /**
     * Làm sạch chuỗi hiển thị: chuẩn hóa Unicode NFC, gom nhiều khoảng trắng thành 1, trim.
     */
    public static function cleanDisplay(string $text): string
    {
        if (class_exists('Normalizer')) {
            $normalized = Normalizer::normalize($text, Normalizer::FORM_C);
            if (is_string($normalized)) {
                $text = $normalized;
            }
        }

        $collapsed = preg_replace('/\s+/u', ' ', trim($text));
        return is_string($collapsed) ? $collapsed : trim($text);
    }

    public function getById(int $id): ?AttributeItem
    {
        if ($id <= 0) {
            return null;
        }
        $this->ensureLoaded();

        return $this->attributesById[$id] ?? null;
    }

    /**
     * Trả về danh sách AttributeItem thuộc cùng một key (gom nhóm runtime).
     *
     * @return list<AttributeItem>
     */
    public function getByKey(string $key): array
    {
        $this->ensureLoaded();
        $normKey = self::normalize($key);

        return array_values($this->attributesByKey[$normKey] ?? []);
    }

    public function findByKeyValue(string $key, string $value): ?AttributeItem
    {
        $this->ensureLoaded();
        $lookup = self::compositeKey(self::normalize($key), self::normalize($value));

        return $this->lookupByKeyValue[$lookup] ?? null;
    }

    /** @return array<int, AttributeItem> */
    public function allById(): array
    {
        $this->ensureLoaded();

        return $this->attributesById;
    }

    /** @return array<string, array<int, AttributeItem>> */
    public function allByKey(): array
    {
        $this->ensureLoaded();

        return $this->attributesByKey;
    }

    /**
     * Trả về catalog theo đúng định dạng cũ (được cache để tránh query lặp).
     *
     * @return array<int, array{id: int, items: array<string, array{key: string, value: string}>}>
     */
    public function catalog(): array
    {
        $this->ensureLoaded();

        return $this->catalogCache;
    }

    /**
     * Đăng ký nóng một AttributeItem mới tạo vào cache runtime mà không cần reload DB.
     */
    public function register(AttributeItem $item): void
    {
        $this->ensureLoaded();
        $this->indexItem($item);
        $this->catalogCache[$item->id] = [
            'id' => $item->id,
            'items' => $item->translations !== []
                ? $item->translations
                : [$item->languageCode => ['key' => $item->key, 'value' => $item->value]],
        ];
    }

    /**
     * Xóa toàn bộ cache runtime khi Attribute bị tạo/sửa/xóa.
     */
    public function invalidate(): void
    {
        $this->loaded = false;
        $this->attributesById = [];
        $this->attributesByKey = [];
        $this->lookupByKeyValue = [];
        $this->catalogCache = [];
    }

    /**
     * Giải mã và gắn localized_attributes cho danh sách dòng variant bằng cache runtime (0 query lặp).
     *
     * @param array<int, array<string, mixed>> $rows
     * @return array<int, array<string, mixed>>
     */
    public function localizeRows(array $rows): array
    {
        if ($rows === []) {
            return [];
        }

        $this->ensureLoaded();

        foreach ($rows as &$row) {
            $decoded = isset($row['attribute_ids']) && $row['attribute_ids'] !== ''
                ? json_decode((string) $row['attribute_ids'], true)
                : null;
            $resolvedIds = is_array($decoded) ? array_map('intval', $decoded) : null;
            $row['resolved_ids'] = $resolvedIds;

            $attributes = [];
            if ($resolvedIds === null) {
                $attributes = json_decode((string) ($row['attributes'] ?? '[]'), true) ?: [];
            } else {
                $lang = (string) ($row['language_code'] ?? RequestLanguage::DEFAULT);
                foreach ($resolvedIds as $id) {
                    $item = $this->attributesById[$id] ?? null;
                    if ($item === null) {
                        continue;
                    }
                    $pair = $item->pairForLanguage($lang);
                    if ($pair['key'] !== '' && $pair['value'] !== '') {
                        $attributes[$pair['key']] = $pair['value'];
                    }
                }
            }
            $row['localized_attributes'] = $attributes;
        }
        unset($row);

        return $rows;
    }

    private function ensureLoaded(): void
    {
        if ($this->loaded) {
            return;
        }

        $this->catalogCache = $this->repository->catalog();
        $this->attributesById = [];
        $this->attributesByKey = [];
        $this->lookupByKeyValue = [];

        foreach ($this->catalogCache as $groupId => $entry) {
            $items = $entry['items'] ?? [];
            if ($items === []) {
                continue;
            }

            $primaryLang = isset($items[RequestLanguage::DEFAULT])
                ? RequestLanguage::DEFAULT
                : (string) array_key_first($items);
            $primaryPair = $items[$primaryLang];

            $item = new AttributeItem(
                id: (int) $groupId,
                key: (string) $primaryPair['key'],
                value: (string) $primaryPair['value'],
                normalizedKey: self::normalize((string) $primaryPair['key']),
                normalizedValue: self::normalize((string) $primaryPair['value']),
                languageCode: $primaryLang,
                translations: $items
            );

            $this->indexItem($item);
        }

        $this->loaded = true;
    }

    private function indexItem(AttributeItem $item): void
    {
        $previous = $this->attributesById[$item->id] ?? null;

        // Nếu đổi root (key) hoặc đổi value: chỉ unset O(1) ở nhánh/khóa cũ, không rebuild mảng
        if ($previous !== null) {
            if ($previous->normalizedKey !== $item->normalizedKey && $previous->normalizedKey !== '') {
                unset($this->attributesByKey[$previous->normalizedKey][$item->id]);
                if (empty($this->attributesByKey[$previous->normalizedKey])) {
                    unset($this->attributesByKey[$previous->normalizedKey]);
                }
            }
            if ($previous->normalizedKey !== '' && $previous->normalizedValue !== '') {
                unset($this->lookupByKeyValue[self::compositeKey($previous->normalizedKey, $previous->normalizedValue)]);
            }
            foreach ($previous->translations as $pair) {
                $nk = self::normalize((string) ($pair['key'] ?? ''));
                $nv = self::normalize((string) ($pair['value'] ?? ''));
                if ($nk !== '' && $nv !== '') {
                    unset($this->lookupByKeyValue[self::compositeKey($nk, $nv)]);
                }
            }
        }

        $this->attributesById[$item->id] = $item;

        if ($item->normalizedKey !== '') {
            $this->attributesByKey[$item->normalizedKey][$item->id] = $item;
        }

        if ($item->normalizedKey !== '' && $item->normalizedValue !== '') {
            $this->lookupByKeyValue[self::compositeKey($item->normalizedKey, $item->normalizedValue)] = $item;
        }

        // Lập chỉ mục thêm cho các bản dịch hiện có để tránh tạo trùng với dữ liệu cũ
        foreach ($item->translations as $pair) {
            $nk = self::normalize((string) ($pair['key'] ?? ''));
            $nv = self::normalize((string) ($pair['value'] ?? ''));
            if ($nk !== '' && $nv !== '') {
                $lookup = self::compositeKey($nk, $nv);
                if (!isset($this->lookupByKeyValue[$lookup])) {
                    $this->lookupByKeyValue[$lookup] = $item;
                }
            }
        }
    }

    private static function compositeKey(string $normalizedKey, string $normalizedValue): string
    {
        return $normalizedKey . "\0" . $normalizedValue;
    }
}
