<?php

class Product extends BaseEntity
{
    use HasRichText;
    use HasName;
    use HasDescription;
    use HasImage;
    use HasSlug;

    public ?int $categoryId;
    public string $categoryName;
    public string $shortDescription;
    public float $price;
    public bool $isNew;
    public bool $isHot;
    /** @var string[] */
    public array $gallery;

    /**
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
        bool $isNew = false,
        bool $isHot = false,
        array $gallery = [],
        string $categoryName = ''
    ) {
        parent::__construct($id);
        $this->categoryId = $categoryId;
        $this->name = $name;
        $this->setDescriptionHtml($description);
        $this->shortDescription = $shortDescription !== '' ? $shortDescription : self::richTextToPlainText($description);
        $this->image = $image;
        $this->price = $price;
        $this->slug = $slug;
        $this->isNew = $isNew;
        $this->isHot = $isHot;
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

    public function getUrl(): string
    {
        return APP_URL . '/san-pham/' . ltrim($this->slug, '/');
    }
}
