<?php

final class AttributeRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    /**
     * Trả về danh sách nhóm thuộc tính kèm mã nhóm key_code và bản dịch key/value theo ngôn ngữ.
     *
     * @return array<int, array{id: int, key_code: string, items: array<string, array{key: string, value: string}>}>
     */
    public function catalog(): array
    {
        $groups = [];
        $rows = $this->pdo->query(
            'SELECT g.id AS group_id, g.key_code, a.language_code, a.attr_key, a.attr_value
             FROM attribute_groups g
             LEFT JOIN attributes a ON a.group_id = g.id
             ORDER BY g.id ASC, a.language_code ASC'
        );

        foreach ($rows as $row) {
            $gid = (int) $row['group_id'];
            if (!isset($groups[$gid])) {
                $groups[$gid] = [
                    'id' => $gid,
                    'key_code' => trim((string) ($row['key_code'] ?? '')),
                    'items' => [],
                ];
            }
            if (!empty($row['language_code'])) {
                $groups[$gid]['items'][(string) $row['language_code']] = [
                    'key' => (string) $row['attr_key'],
                    'value' => (string) $row['attr_value'],
                ];
            }
        }

        foreach ($groups as &$group) {
            if ($group['key_code'] === '' && $group['items'] !== []) {
                $basePair = $group['items'][RequestLanguage::DEFAULT] ?? reset($group['items']);
                $group['key_code'] = self::keyCodeFromText((string) ($basePair['key'] ?? ''));
            }
        }
        unset($group);

        return $groups;
    }

    public static function keyCodeFromText(string $key): string
    {
        if (trim($key) === '') {
            return '';
        }
        $slug = SlugGenerator::fromText($key);
        return $slug !== '' ? substr($slug, 0, 80) : '';
    }

    /**
     * Tạo mới hoặc cập nhật bản dịch key/value cho một nhóm thuộc tính.
     *
     * @param array<string, array{key: string, value: string}> $items
     */
    public function save(int $groupId, array $items): int
    {
        if ($items === []) {
            throw new ValidationException('Cần nhập ít nhất một bản dịch (Key và Value).');
        }

        return PdoTransaction::run($this->pdo, function () use ($groupId, $items): int {
            $primaryPair = $items[RequestLanguage::DEFAULT] ?? reset($items);
            $keyCode = self::keyCodeFromText((string) ($primaryPair['key'] ?? ''));

            if ($groupId === 0) {
                $insertGroup = $this->pdo->prepare('INSERT INTO attribute_groups (key_code) VALUES (?)');
                $insertGroup->execute([$keyCode !== '' ? $keyCode : null]);
                $groupId = (int) $this->pdo->lastInsertId();
            } else {
                $check = $this->pdo->prepare('SELECT id, key_code FROM attribute_groups WHERE id = ? FOR UPDATE');
                $check->execute([$groupId]);
                $existingGroup = $check->fetch();
                if (!$existingGroup) {
                    throw new ValidationException('Nhóm thuộc tính không tồn tại.');
                }
                if (trim((string) ($existingGroup['key_code'] ?? '')) === '' && $keyCode !== '') {
                    $updateCode = $this->pdo->prepare('UPDATE attribute_groups SET key_code = ? WHERE id = ?');
                    $updateCode->execute([$keyCode, $groupId]);
                }
            }

            $upsert = $this->pdo->prepare(
                'INSERT INTO attributes (group_id, language_code, attr_key, attr_value)
                 VALUES (?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE attr_key = VALUES(attr_key), attr_value = VALUES(attr_value)'
            );

            try {
                foreach ($items as $languageCode => $pair) {
                    $upsert->execute([$groupId, $languageCode, $pair['key'], $pair['value']]);
                }
            } catch (PDOException $e) {
                if (($e->errorInfo[1] ?? null) === 1062) {
                    throw new ValidationException('Cặp thuộc tính (Key / Value) này đã tồn tại trong cùng ngôn ngữ.');
                }
                throw $e;
            }

            return $groupId;
        });
    }

    public function delete(int $groupId): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM attribute_groups WHERE id = ?');
        $stmt->execute([$groupId]);
    }

    /**
     * Tìm theo cặp (key, value) đã chuẩn hóa; nếu chưa có thì tự động tạo mới.
     * An toàn khi chạy đồng thời nhờ UNIQUE KEY uq_attributes_lang_kv + SAVEPOINT.
     *
     * @return array{id: int, key: string, value: string, language_code: string}
     */
    public function findOrCreateByPair(
        string $key,
        string $value,
        string $normalizedKey,
        string $normalizedValue,
        string $languageCode = RequestLanguage::DEFAULT
    ): array {
        $existing = $this->findByNormalizedPair($normalizedKey, $normalizedValue, $languageCode);
        if ($existing !== null) {
            return $existing;
        }

        $create = function () use ($key, $value, $normalizedKey, $normalizedValue, $languageCode): array {
            $useSavepoint = $this->pdo->inTransaction();
            $savepoint = 'sp_attr_' . bin2hex(random_bytes(4));
            if ($useSavepoint) {
                $this->pdo->exec("SAVEPOINT {$savepoint}");
            }

            try {
                $keyCode = self::keyCodeFromText($key);
                $insertGroup = $this->pdo->prepare('INSERT INTO attribute_groups (key_code) VALUES (?)');
                $insertGroup->execute([$keyCode !== '' ? $keyCode : null]);
                $groupId = (int) $this->pdo->lastInsertId();

                $insert = $this->pdo->prepare(
                    'INSERT INTO attributes (group_id, language_code, attr_key, attr_value)
                     VALUES (?, ?, ?, ?)'
                );
                $insert->execute([$groupId, $languageCode, $key, $value]);

                if ($useSavepoint) {
                    $this->pdo->exec("RELEASE SAVEPOINT {$savepoint}");
                }

                return [
                    'id' => $groupId,
                    'key' => $key,
                    'value' => $value,
                    'language_code' => $languageCode,
                ];
            } catch (PDOException $e) {
                if ($useSavepoint) {
                    $this->pdo->exec("ROLLBACK TO SAVEPOINT {$savepoint}");
                    $this->pdo->exec("RELEASE SAVEPOINT {$savepoint}");
                }
                if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                    $concurrent = $this->findByNormalizedPair($normalizedKey, $normalizedValue, $languageCode);
                    if ($concurrent !== null) {
                        return $concurrent;
                    }
                }
                throw $e;
            }
        };

        return $this->pdo->inTransaction()
            ? $create()
            : PdoTransaction::run($this->pdo, $create);
    }

    /**
     * Tìm bản ghi thuộc tính theo key/value đã chuẩn hóa (so khớp không phân biệt hoa/thường và khoảng trắng thừa).
     *
     * @return ?array{id: int, key: string, value: string, language_code: string}
     */
    private function findByNormalizedPair(
        string $normalizedKey,
        string $normalizedValue,
        string $languageCode
    ): ?array {
        $stmt = $this->pdo->prepare(
            'SELECT group_id, language_code, attr_key, attr_value
             FROM attributes
             WHERE LOWER(TRIM(attr_key)) = :k AND LOWER(TRIM(attr_value)) = :v
             ORDER BY (language_code = :lang) DESC, group_id ASC
             LIMIT 1'
        );
        $stmt->execute([
            ':k' => $normalizedKey,
            ':v' => $normalizedValue,
            ':lang' => $languageCode,
        ]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }

        return [
            'id' => (int) $row['group_id'],
            'key' => (string) $row['attr_key'],
            'value' => (string) $row['attr_value'],
            'language_code' => (string) $row['language_code'],
        ];
    }

    public function localizeRows(array $rows): array
    {
        $ids = [];
        foreach ($rows as &$row) {
            $decoded = isset($row['attribute_ids']) && $row['attribute_ids'] !== ''
                ? json_decode((string) $row['attribute_ids'], true)
                : null;
            $row['resolved_ids'] = is_array($decoded) ? array_map('intval', $decoded) : null;
            foreach ($row['resolved_ids'] ?? [] as $id) {
                if ($id > 0) {
                    $ids[$id] = $id;
                }
            }
        }
        unset($row);

        $byGroup = [];
        if ($ids !== []) {
            $marks = implode(',', array_fill(0, count($ids), '?'));
            $stmt = $this->pdo->prepare("SELECT group_id, language_code, attr_key, attr_value FROM attributes WHERE group_id IN ($marks)");
            $stmt->execute(array_values($ids));
            foreach ($stmt->fetchAll() as $entry) {
                $byGroup[(int) $entry['group_id']][(string) $entry['language_code']] = [
                    'key' => (string) $entry['attr_key'],
                    'value' => (string) $entry['attr_value'],
                ];
            }
        }

        foreach ($rows as &$row) {
            $attributes = [];
            if ($row['resolved_ids'] === null) {
                $attributes = json_decode((string) ($row['attributes'] ?? '[]'), true) ?: [];
            } else {
                $lang = (string) ($row['language_code'] ?? 'vi');
                foreach ($row['resolved_ids'] as $id) {
                    $translations = $byGroup[$id] ?? [];
                    if ($translations === []) {
                        continue;
                    }
                    $pair = $translations[$lang] ?? $translations['vi'] ?? reset($translations);
                    if (!empty($pair['key']) && ($pair['value'] ?? '') !== '') {
                        $attributes[$pair['key']] = $pair['value'];
                    }
                }
            }
            $row['localized_attributes'] = $attributes;
        }
        unset($row);

        return $rows;
    }

    public static function selectedIds(mixed $selection, array $catalog): array
    {
        if (!is_array($selection)) {
            return [];
        }
        $ids = array_values(array_unique(array_filter(array_map('intval', $selection), static fn(int $id): bool => $id > 0)));
        $seenKeys = [];
        foreach ($ids as $id) {
            if (!isset($catalog[$id])) {
                throw new ValidationException('Thuộc tính không tồn tại.');
            }
            $items = $catalog[$id]['items'] ?? [];
            foreach ($items as $lang => $pair) {
                $normKey = mb_strtolower(trim((string) ($pair['key'] ?? '')), 'UTF-8');
                if ($normKey === '') {
                    continue;
                }
                if (isset($seenKeys[$lang][$normKey])) {
                    throw new ValidationException('Mỗi biến thể chỉ được chọn 1 giá trị cho cùng một thuộc tính (' . ($pair['key'] ?? '') . ').');
                }
                $seenKeys[$lang][$normKey] = $id;
            }
        }
        return $ids;
    }
}
