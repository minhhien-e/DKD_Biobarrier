
<?php

class ContentFormPayloadBuilder
{
    public function __construct(
        private ImageUploader $uploadService
    ) {
    }

    public function build(
        array $schema,
        array $existing,
        array $post,
        array $files
    ): array {
        $payload = [
            'title' => (string) ($existing['title'] ?? ''),
            'subtitle' => (string) ($existing['subtitle'] ?? ''),
            'paragraphs' => json_decode(
                (string) ($existing['paragraphs'] ?? '[]'),
                true
            ) ?: [],
            'image' => (string) ($existing['image'] ?? ''),
            'meta' => json_decode(
                (string) ($existing['meta'] ?? '{}'),
                true
            ) ?: [],
            'is_visible' => isset($post['is_visible'])
                ? (int) $post['is_visible']
                : (int) ($existing['is_visible'] ?? 1),
        ];

        foreach ($schema['fields'] as $field) {
            $name = $field['name'];
            $type = $field['type'];

            if (str_starts_with($name, 'meta.')) {
                continue;
            }

            if ($type === 'image') {
                $uploaded = $this->uploadService->upload(
                    $files['image_file'] ?? null
                );

                if ($uploaded !== null) {
                    $payload[$name] = $uploaded;
                }

                continue;
            }

            if (in_array($type, ['paragraphs', 'richtext'], true)) {
                $lines = preg_split(
                    '/\r\n|\r|\n/',
                    trim((string) ($post['paragraphs_text'] ?? ''))
                );

                $payload['paragraphs'] = array_values(
                    array_filter(array_map('trim', $lines ?: []))
                );

                continue;
            }

            $value = trim((string) ($post[$name] ?? ''));

            if (!empty($field['required']) && $value === '') {
                throw new ValidationException(
                    Translator::translate('feedback.please_enter', [
                        'field' => $field['label'],
                    ]),
                    [
                        $name => Translator::translate(
                            'feedback.required_field'
                        ),
                    ]
                );
            }

            $payload[$name] = $value;
        }

        return $payload;
    }
}
