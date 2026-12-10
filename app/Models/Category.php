<?php

class Category extends BaseTreeEntity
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
        array $products = [],
        ?int $parentId = null
    ) {
        parent::__construct($id, $parentId);
        $this->name = $name;
        $this->description = $description;
        $this->image = $image;
        $this->slug = $slug;
        $this->products = $products;
    }
}
