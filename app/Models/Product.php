<?php

class Product extends BaseEntity
{
    use HasRichText;
    use HasName;
    use HasDescription;
    use HasImage;
    use HasSlug;
    use HasLanguage;

    public ?int $categoryId;
    public string $categoryName;
    public string $shortDescription;
    public float $price;
    /** @var list<string> */
    public readonly array $badges;
    /** @var string[] */
    public array $gallery;
    /** @var Review[] */
    public array $reviews = [];

    /**
     * @param array<mixed> $badges
     * @param string[] $gallery
     */
    public function __construct(
        ?int $id = null,
        ?int $categoryId = null,
        string $name = '',
        string $description = '',
        string $shortDescription = '',
        string $image = '',
        float $price = 0,
        string $slug = '',
        array $badges = [],
        array $gallery = [],
        string $categoryName = '',
        public string $sku = ''
    ) {
        parent::__construct($id);
        $this->categoryId = $categoryId;
        $this->name = $name;
        $this->setDescriptionHtml($description);
        $this->shortDescription = $shortDescription !== '' ? $shortDescription : self::richTextToPlainText($description);
        $this->image = $image;
        $this->price = $price;
        $this->slug = $slug;
        $this->badges = array_values(array_unique(array_filter(
            $badges,
            static fn(mixed $badge): bool => is_string($badge) && trim($badge) !== ''
        )));
        $this->gallery = !empty($gallery) ? $gallery : ($image !== '' ? [$image] : []);
        $this->categoryName = $categoryName;
    }

    public function getCategoryId(): ?int
    {
        return $this->categoryId;
    }

    public function getFormattedPrice(): string
    {
        return number_format($this->price, 0, ',', '.') . ' đ';
    }

    /** @return array{ratingValue: float, reviewCount: int}|null */
    public function getReviewSummary(): ?array
    {
        $count = count($this->reviews);
        if ($count === 0) {
            return null;
        }

        return [
            'ratingValue' => round(array_sum(array_column($this->reviews, 'rating')) / $count, 2),
            'reviewCount' => $count,
        ];
    }
}
