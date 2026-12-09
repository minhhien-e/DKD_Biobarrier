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
    /** @var array<string, mixed> */
    public array $meta;

    // Cờ cấu hình hiển thị động các trường ở FE / Admin
    public bool $hasTitle;
    public bool $hasSubtitle;
    public bool $hasParagraphs;
    public bool $hasQuote;
    public bool $hasImage;
    public bool $hasMeta;

    /**
     * @param string[] $paragraphs
     * @param array<string, mixed> $meta
     */
    public function __construct(
        string $key,
        string $title = '',
        string $subtitle = '',
        array $paragraphs = [],
        string $quote = '',
        string $image = '',
        array $meta = [],
        ?bool $hasTitle = null,
        ?bool $hasSubtitle = null,
        ?bool $hasParagraphs = null,
        ?bool $hasQuote = null,
        ?bool $hasImage = null,
        ?bool $hasMeta = null
    ) {
        $this->key = $key;
        $this->title = $title;
        $this->subtitle = $subtitle;
        $this->paragraphs = $paragraphs;
        $this->quote = $quote;
        $this->image = $image;
        $this->meta = $meta;

        $this->hasTitle = $hasTitle ?? ($title !== '');
        $this->hasSubtitle = $hasSubtitle ?? ($subtitle !== '');
        $this->hasParagraphs = $hasParagraphs ?? !empty($paragraphs);
        $this->hasQuote = $hasQuote ?? ($quote !== '');
        $this->hasImage = $hasImage ?? ($image !== '');
        $this->hasMeta = $hasMeta ?? !empty($meta);
    }

    public function getMeta(string $key, mixed $default = null): mixed
    {
        return $this->meta[$key] ?? $default;
    }
}
