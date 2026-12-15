<?php

class Product extends BaseEntity
{
    use HasRichText;
    use HasName;
    use HasDescription;
    use HasImage;
    use HasSlug;
    use HasLanguage;
    use HasTranslationGroup;

    public ?int $categoryId;
    public string $categoryName;
    /** @var int[] */
    public array $categoryIds;
    /** @var string[] */
    public array $categoryNames;
    public string $shortDescription;
    public float $price;
    public readonly ProductGroup $group;
    /** @var list<string> */
    public readonly array $badges;
    /** @var string[] */
    public array $gallery;
    /** @var Review[] */
    public array $reviews = [];
    /** @var array{ratingValue: float, reviewCount: int}|null */
    private ?array $groupReviewSummary = null;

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
        string $slug = '',
        array $badges = [],
        array $gallery = [],
        string $categoryName = '',
        ?ProductGroup $group = null,
        ?float $price = null,
        array $categoryIds = [],
        array $categoryNames = []
    ) {
        parent::__construct($id);
        $this->categoryIds = array_values(array_unique(array_filter(array_map('intval', $categoryIds), static fn(int $v): bool => $v > 0)));
        if ($this->categoryIds === [] && $categoryId !== null && $categoryId > 0) {
            $this->categoryIds = [$categoryId];
        }
        $this->categoryId = $categoryId ?? ($this->categoryIds[0] ?? null);
        $this->categoryNames = array_values(array_filter(array_map('trim', $categoryNames), static fn(string $v): bool => $v !== ''));
        if ($this->categoryNames === [] && trim($categoryName) !== '') {
            $this->categoryNames = [trim($categoryName)];
        }
        $this->name = $name;
        $this->setDescriptionHtml($description);
        $this->shortDescription = $shortDescription !== '' ? $shortDescription : self::richTextToPlainText($description);
        $this->group = $group ?? new ProductGroup();
        $this->image = $image !== '' ? $image : $this->group->image;
        $this->price = $price ?? $this->group->price;
        $this->groupId = $this->group->id;
        $this->slug = $slug;
        $sourceBadges = $badges !== [] ? $badges : $this->group->badges;
        $this->badges = array_values(array_unique(array_filter(
            $sourceBadges,
            static fn(mixed $badge): bool => is_string($badge) && trim($badge) !== ''
        )));
        $sourceGallery = $gallery !== [] ? $gallery : $this->group->gallery;
        $this->gallery = !empty($sourceGallery) ? $sourceGallery : ($this->image !== '' ? [$this->image] : []);
        $this->categoryName = $this->categoryNames !== [] ? implode(', ', $this->categoryNames) : $categoryName;
    }

    public function getCategoryId(): ?int
    {
        return $this->categoryId;
    }

    public function getFormattedPrice(): string
    {
        return Currency::format($this->price, $this->languageCode);
    }

    /** @param list<Review> $reviews */
    public function setGroupReviews(array $reviews): void
    {
        $this->groupReviewSummary = self::summarizeReviews($reviews);
        $this->reviews = array_values(array_filter(
            $reviews,
            fn(Review $review): bool => $review->productId === $this->id
        ));
    }

    /** @return array{ratingValue: float, reviewCount: int}|null */
    public function getReviewSummary(): ?array
    {
        return $this->groupReviewSummary ?? self::summarizeReviews($this->reviews);
    }

    /** @param list<Review> $reviews @return array{ratingValue: float, reviewCount: int}|null */
    private static function summarizeReviews(array $reviews): ?array
    {
        $count = count($reviews);
        if ($count === 0) {
            return null;
        }

        return [
            'ratingValue' => round(array_sum(array_column($reviews, 'rating')) / $count, 2),
            'reviewCount' => $count,
        ];
    }
}
