<?php

class News extends BaseEntity
{
    use HasTitle;
    use HasDescription;
    use HasImage;
    use HasSlug;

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
        string $content = ''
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

    public function getUrl(): string
    {
        return APP_URL . '/blog-lam-dep/' . ltrim($this->slug, '/');
    }
}
