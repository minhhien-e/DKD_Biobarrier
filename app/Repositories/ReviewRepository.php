<?php

class ReviewRepository extends BasePdoRepository implements ReviewRepositoryInterface, AdminReviewRepositoryInterface
{
    protected string $table = 'reviews';

    public function search(string $term, ?int $productId = null): array
    {
        return $this->findTextMatches('author', $term, 'product_id', $productId === null ? null : [$productId]);
    }

    protected function selectSql(): string
    {
        return 'SELECT reviews.*, products.name AS product_name
                FROM reviews LEFT JOIN products ON products.id = reviews.product_id';
    }

    public function findById(int $id): ?Review
    {
        $row = $this->findRow('id', $id);
        return $row === null ? null : $this->hydrate($row);
    }

    public function findByProductId(int $productId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT * FROM reviews WHERE product_id = :product_id AND rating BETWEEN 1 AND 5 ORDER BY id DESC'
        );
        $statement->execute([':product_id' => $productId]);

        return array_map($this->hydrate(...), $statement->fetchAll());
    }

    public function findByProductGroupId(int $groupId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT reviews.* FROM reviews JOIN products ON products.id = reviews.product_id
             WHERE products.group_id = :group_id AND reviews.rating BETWEEN 1 AND 5 ORDER BY reviews.id DESC'
        );
        $statement->execute(['group_id' => $groupId]);

        return array_map($this->hydrate(...), $statement->fetchAll());
    }

    protected function hydrate(array $row): Review
    {
        return new Review(
            id: (int) $row['id'],
            image: $this->resolveUrl($row['image'] ?? ''),
            avatar: $this->resolveUrl($row['avatar'] ?? ''),
            content: (string) ($row['content'] ?? ''),
            author: (string) $row['author'],
            customer_type: (string) ($row['customer_type'] ?? ''),
            rating: (int) ($row['rating'] ?? 5),
            productId: isset($row['product_id']) ? (int) $row['product_id'] : null,
            productName: (string) ($row['product_name'] ?? '')
        );
    }
}
