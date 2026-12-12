<?php

class News extends BaseEntity
{
    use HasTitle;
    use HasDescription;
    use HasImage;
    use HasSlug;
    use HasLanguage;
    use HasTranslationGroup;

    public string $publishedAt;
    public string $location;
    public string $content;

    public function __construct(
        ?int $id = null,
        string $title = '',
        string $description = '',
        string $image = '',
        string $slug = '',
        string $publishedAt = '',
        string $location = '',
        string $content = '',
        public ?int $categoryId = null,
        public string $categoryName = ''
    ) {
        parent::__construct($id);
        $this->title = $title;
        $this->description = $description;
        $this->image = $image;
        $this->slug = $slug;
        $this->publishedAt = $publishedAt;
        $this->location = $location;
        $this->content = $content;
    }

    public function getPublishedDate(): ?string
    {
        return self::normalizePublishedDate($this->publishedAt);
    }

    public static function normalizePublishedDate(string $value): ?string
    {
        $value = trim($value);
        if (preg_match('/^(\d{1,2})\s+tháng\s+(\d{1,2}),\s*(\d{4})$/uiD', $value, $parts)) {
            $value = sprintf('%04d-%02d-%02d', (int) $parts[3], (int) $parts[2], (int) $parts[1]);
        }

        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $value, $parts)) {
            return null;
        }

        return checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]) ? $value : null;
    }
}
