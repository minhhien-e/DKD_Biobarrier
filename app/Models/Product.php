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
    public string $shortDescription;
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
        ?ProductGroup $group = null
    ) {
        parent::__construct($id);
        $this->categoryId = $categoryId;
        $this->name = $name;
        $this->setDescriptionHtml($description);
        $this->shortDescription = $shortDescription !== '' ? $shortDescription : self::richTextToPlainText($description);
        $this->image = $image;
        $this->group = $group ?? new ProductGroup();
        $this->groupId = $this->group->id;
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
        return number_format($this->group->price, 0, ',', '.') . ' đ';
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
