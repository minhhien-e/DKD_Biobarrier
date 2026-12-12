
<?php

class SeoMetaValidator
{
    private const LIMITS = [
        'title' => 255,
        'description' => 320,
        'canonical_url' => 500,
        'robots' => 100,
        'og_title' => 255,
        'og_description' => 320,
        'og_image' => 500,
    ];

    public function validate(array $input): array
    {
        $data = [];

        foreach (self::LIMITS as $field => $limit) {
            $value = $input[$field] ?? '';

            if (
                !is_string($value)
                || mb_strlen(trim($value), 'UTF-8') > $limit
            ) {
                throw new ValidationException(
                    Translator::translate('validation.invalid_metadata'),
                    [
                        $field => Translator::translate(
                            'validation.max_length',
                            ['limit' => $limit]
                        ),
                    ]
                );
            }

            $data[$field] = trim($value);
        }

        $this->validateUrl(
            $data,
            'canonical_url',
            'admin.seo_canonical',
            false
        );

        $this->validateUrl(
            $data,
            'og_image',
            'admin.seo_share_image',
            true
        );

        $data['is_active'] = ($input['is_active'] ?? null) === '1' ? 1 : 0;

        return $data;
    }

    private function validateUrl(
        array $data,
        string $field,
        string $labelKey,
        bool $allowFragment
    ): void {
        if (
            $data[$field] !== ''
            && seo_absolute_url(
                $data[$field],
                allowFragment: $allowFragment
            ) === null
        ) {
            throw new ValidationException(
                Translator::translate('feedback.invalid_field', [
                    'field' => Translator::translate($labelKey),
                ]),
                [
                    $field => Translator::translate('validation.valid_url'),
                ]
            );
        }
    }
}
