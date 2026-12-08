<?php

class Category extends BaseEntity
{
    use HasName;
    use HasDescription;
    use HasImage;
    use HasSlug;

    /** @var Product[] */
    public array $products = [];

    /**
     * @param Product[] $products
     */
    public function __construct(
        ?int $id = null,
        string $name = '',
        string $description = '',
        string $image = '',
        string $slug = '',
        array $products = []
    ) {
        parent::__construct($id);
        $this->name = $name;
        $this->description = $description;
        $this->image = $image;
        $this->slug = $slug;
        $this->products = $products;
    }

    public function getUrl(): string
    {
        return APP_URL . '/cham-soc-da/' . ltrim($this->slug, '/');
    }
}
