<?php

class ContentFormMapper
{
    public function __construct(private ImageUploader $uploadService)
    {
    }

    public function buildPayload(array $schema, array $existing, array $post, array $files): array
    {
        // Bắt đầu từ dữ liệu cũ để KHÔNG làm mất dữ liệu khi cập nhật một phần
        $payload = [
            'title' => (string) ($existing['title'] ?? ''),
            'subtitle' => (string) ($existing['subtitle'] ?? ''),
            'paragraphs' => json_decode((string) ($existing['paragraphs'] ?? '[]'), true) ?: [],
            'image' => (string) ($existing['image'] ?? ''),
            'meta' => json_decode((string) ($existing['meta'] ?? '{}'), true) ?: [],
            'is_visible' => isset($post['is_visible']) ? (int) $post['is_visible'] : (int) ($existing['is_visible'] ?? 1),
        ];

        foreach ($schema['fields'] as $field) {
            $name = $field['name'];
            $type = $field['type'];

            if ($type === 'image' && !str_starts_with($name, 'meta.')) {
                $uploaded = $this->uploadService->upload($files['image_file'] ?? null);
                if ($uploaded !== null) {
                    $payload[$name] = $uploaded;
                }
                continue;
            }

            if (in_array($type, ['paragraphs', 'richtext'], true) && !str_starts_with($name, 'meta.')) {
                $lines = preg_split('/\r\n|\r|\n/', trim((string) ($post['paragraphs_text'] ?? '')));
                $payload['paragraphs'] = array_values(array_filter(array_map('trim', $lines ?: [])));
                continue;
            }

            if (!str_starts_with($name, 'meta.')) {
                $val = trim((string) ($post[$name] ?? ''));
                if (!empty($field['required']) && $val === '') {
                    throw new ValidationException('Vui lòng nhập "' . $field['label'] . '".', [
                        $name => 'Trường này là bắt buộc.',
                    ]);
                }
                $payload[$name] = $val;
                continue;
            }

            // Các trường nằm trong meta (hỗ trợ cả chấm lồng nhau như meta.address.text và meta.items)
            $metaPath = substr($name, 5);
            if ($type === 'list') {
                $submittedList = $post['meta_list'][$metaPath] ?? [];
                $listFiles = $files['meta_list_files'] ?? null;
                $cleanList = [];

                foreach ($submittedList as $rowIdx => $rowValues) {
                    if (!is_array($rowValues)) {
                        continue;
                    }
                    $cleanRow = [];
                    foreach ($field['itemFields'] as $sub) {
                        $subKey = $sub['key'];
                        $subType = $sub['type'];

                        if ($subType === 'image') {
                            $file = $this->extractNestedFile($listFiles, $metaPath, $rowIdx, $subKey);
                            $uploaded = $this->uploadService->upload($file);
                            $cleanRow[$subKey] = $uploaded ?: trim((string) ($rowValues[$subKey] ?? ''));
                        } elseif ($subType === 'boolean') {
                            $cleanRow[$subKey] = (($rowValues[$subKey] ?? '0') === '1');
                        } elseif (in_array($subType, ['paragraphs', 'richtext'], true)) {
                            $lines = preg_split('/\r\n|\r|\n/', trim((string) ($rowValues[$subKey] ?? '')));
                            $cleanRow[$subKey] = $subType === 'richtext' ? [trim((string) ($rowValues[$subKey] ?? ''))] : array_values(array_filter(array_map('trim', $lines ?: [])));
                        } else {
                            $cleanRow[$subKey] = trim((string) ($rowValues[$subKey] ?? ''));
                        }
                    }

                    // Giữ lại các khóa kỹ thuật ẩn nếu có (ví dụ dynamicChildren của menu)
                    if (isset($rowValues['dynamicChildren']) && $rowValues['dynamicChildren'] !== '') {
                        $cleanRow['dynamicChildren'] = $rowValues['dynamicChildren'];
                    }

                    $cleanList[] = $cleanRow;
                }

                $this->setNestedValue($payload['meta'], $metaPath, $cleanList);
            } else {
                $val = trim((string) ($post['meta_flat'][$metaPath] ?? ''));
                $this->setNestedValue($payload['meta'], $metaPath, $val);
            }
        }

        return $payload;
    }

    /** @param array<string, mixed> $array */
    private function setNestedValue(array &$array, string $dotPath, mixed $value): void
    {
        $parts = explode('.', $dotPath);
        $ref = &$array;
        foreach ($parts as $part) {
            if (!isset($ref[$part]) || !is_array($ref[$part])) {
                $ref[$part] = [];
            }
            $ref = &$ref[$part];
        }
        $ref = $value;
    }

    /**
     * Trích xuất 1 file đơn từ mảng $files lồng nhau của meta_list_files[listKey][rowIdx][fieldKey].
     *
     * @param array<string, mixed>|null $files
     * @return array<string, mixed>|null
     */
    private function extractNestedFile(?array $files, string $listKey, int|string $rowIdx, string $fieldKey): ?array
    {
        if (empty($files['name'][$listKey][$rowIdx][$fieldKey])) {
            return null;
        }

        return [
            'name' => $files['name'][$listKey][$rowIdx][$fieldKey],
            'type' => $files['type'][$listKey][$rowIdx][$fieldKey],
            'tmp_name' => $files['tmp_name'][$listKey][$rowIdx][$fieldKey],
            'error' => $files['error'][$listKey][$rowIdx][$fieldKey],
            'size' => $files['size'][$listKey][$rowIdx][$fieldKey],
        ];
    }
}
