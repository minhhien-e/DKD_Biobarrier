<?php

class Category extends BaseTreeEntity
{
    use HasName;
    use HasDescription;
    use HasImage;
    use HasSlug;
    use HasLanguage;
    use HasTranslationGroup;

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
        ?int $parentId = null,
        string $languageCode = RequestLanguage::DEFAULT
    ) {
        parent::__construct($id, $parentId);
        $this->name = $name;
        $this->description = $description;
        $this->image = $image;
        $this->slug = $slug;
        $this->languageCode = $languageCode;
        $this->products = $products;
    }
}
