<?php

class NewsCategory extends BaseTreeEntity
{
    use HasName;
    use HasDescription;
    use HasImage;
    use HasSlug;
    use HasLanguage;

    public function __construct(
        ?int $id = null,
        string $name = '',
        string $description = '',
        string $image = '',
        string $slug = '',
        ?int $parentId = null
    ) {
        parent::__construct($id, $parentId);
        $this->name = $name;
        $this->description = $description;
        $this->image = $image;
        $this->slug = $slug;
    }
}
