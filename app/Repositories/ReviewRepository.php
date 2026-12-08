<?php

class ReviewRepository extends BasePdoRepository implements ReviewRepositoryInterface, WritableRepositoryInterface
{
    protected string $table = 'reviews';

    protected function hydrate(array $row): Review
    {
        return new Review(
            id: (int) $row['id'],
            image: $this->resolveUrl($row['image'] ?? ''),
            avatar: $this->resolveUrl($row['avatar'] ?? ''),
            content: (string) ($row['content'] ?? ''),
            author: (string) $row['author'],
            customer_type: (string) ($row['customer_type'] ?? ''),
            rating: (int) ($row['rating'] ?? 5)
        );
    }
}
