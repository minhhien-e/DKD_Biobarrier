<?php

class Review extends BaseEntity
{
    use HasImage;

    public string $avatar;
    public string $content;
    public string $author;
    public string $customer_type;
    public int $rating;

    public function __construct(
        ?int $id = null,
        string $image = '',
        string $avatar = '',
        string $content = '',
        string $author = '',
        string $customer_type = '',
        int $rating = 5
    ) {
        parent::__construct($id);
        $this->image = $image;
        $this->avatar = $avatar;
        $this->content = $content;
        $this->author = $author;
        $this->customer_type = $customer_type;
        $this->rating = max(1, min(5, $rating));
    }
}
