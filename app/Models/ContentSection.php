<?php

class ContentSection
{
    public string $key;
    public string $title;
    public string $subtitle;
    /** @var string[] */
    public array $paragraphs;
    public string $quote;
    public string $image;
    /** @var array{text?: string, url?: string} */
    public array $button;
    /** @var array<string, mixed> */
    public array $meta;

    /**
     * @param string[] $paragraphs
     * @param array{text?: string, url?: string} $button
     * @param array<string, mixed> $meta
     */
    public function __construct(
        string $key,
        string $title = '',
        string $subtitle = '',
        array $paragraphs = [],
        string $quote = '',
        string $image = '',
        array $button = [],
        array $meta = []
    ) {
        $this->key = $key;
        $this->title = $title;
        $this->subtitle = $subtitle;
        $this->paragraphs = $paragraphs;
        $this->quote = $quote;
        $this->image = $image;
        $this->button = $button;
        $this->meta = $meta;
    }

    public function getMeta(string $key, mixed $default = null): mixed
    {
        return $this->meta[$key] ?? $default;
    }
}
