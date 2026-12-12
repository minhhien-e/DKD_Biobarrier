
<?php

class ContentMetaMapper
{
    public function __construct(
        private ImageUploader $uploadService
    ) {
    }

    public function map(
        array $schema,
        array &$payload,
        array $post,
        array $files
    ): void {
        foreach ($schema['fields'] as $field) {
            $name = $field['name'];

            if (!str_starts_with($name, 'meta.')) {
                continue;
            }

            $metaPath = substr($name, 5);

            if ($field['type'] === 'list') {
                $list = $this->mapList(
                    $field,
                    $post['meta_list'][$metaPath] ?? [],
                    $files['meta_list_files'] ?? null,
                    $metaPath
                );

                $this->setNestedValue(
                    $payload['meta'],
                    $metaPath,
                    $list
                );

                continue;
            }

            $value = trim(
                (string) ($post['meta_flat'][$metaPath] ?? '')
            );

            $this->setNestedValue(
                $payload['meta'],
                $metaPath,
                $value
            );
        }
    }

    private function mapList(
        array $field,
        mixed $submittedList,
        ?array $listFiles,
        string $metaPath
    ): array {
        if (!is_array($submittedList)) {
            return [];
        }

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
                    $file = $this->extractNestedFile(
                        $listFiles,
                        $metaPath,
                        $rowIdx,
                        $subKey
                    );

                    $cleanRow[$subKey] = $this->uploadService->uploadOrKeep(
                        $file,
                        $rowValues[$subKey] ?? ''
                    );
                } elseif ($subType === 'boolean') {
                    $cleanRow[$subKey] = (
                        ($rowValues[$subKey] ?? '0') === '1'
                    );
                } elseif (in_array($subType, ['paragraphs', 'richtext'], true)) {
                    $value = trim(
                        (string) ($rowValues[$subKey] ?? '')
                    );

                    $lines = preg_split('/\r\n|\r|\n/', $value);

                    $cleanRow[$subKey] = $subType === 'richtext'
                        ? [$value]
                        : array_values(
                            array_filter(array_map('trim', $lines ?: []))
                        );
                } else {
                    $cleanRow[$subKey] = trim(
                        (string) ($rowValues[$subKey] ?? '')
                    );
                }
            }

            // Giữ lại khóa kỹ thuật ẩn.
            if (
                isset($rowValues['dynamicChildren'])
                && $rowValues['dynamicChildren'] !== ''
            ) {
                $cleanRow['dynamicChildren'] = $rowValues['dynamicChildren'];
            }

            $cleanList[] = $cleanRow;
        }

        return $cleanList;
    }

    private function setNestedValue(
        array &$array,
        string $dotPath,
        mixed $value
    ): void {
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
     * @param array<string, mixed>|null $files
     * @return array<string, mixed>|null
     */
    private function extractNestedFile(
        ?array $files,
        string $listKey,
        int|string $rowIdx,
        string $fieldKey
    ): ?array {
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
