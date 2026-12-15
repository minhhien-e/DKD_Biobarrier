<?php

class ContentSection
{
    use HasRichText;

    /** @var string[] */
    public array $paragraphs;

    /**
     * @param string[] $paragraphs
     * @param array<string, mixed> $meta
     */
    public function __construct(
        public string $key,
        public string $title = '',
        public string $subtitle = '',
        array $paragraphs = [],
        public string $image = '',
        public array $meta = [],
        public bool $isVisible = true,
        public string $languageCode = RequestLanguage::DEFAULT,
        public string $pageKey = '',
    ) {
        $this->paragraphs = array_map(
            static fn(mixed $paragraph): string => self::sanitizeRichText((string) $paragraph),
            $paragraphs
        );
    }

    public function getMeta(string $key, mixed $default = null): mixed
    {
        return $this->meta[$key] ?? $default;
    }
}
