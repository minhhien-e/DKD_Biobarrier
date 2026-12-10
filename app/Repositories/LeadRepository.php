<?php

class LeadRepository implements LeadSubmissionRepositoryInterface, AdminLeadRepositoryInterface
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /** @return array<int, array<string, mixed>> */
    public function findAll(string $searchTerm = ''): array
    {
        $sql = 'SELECT l.*, p.name AS product_name
                FROM `leads` l
                LEFT JOIN `products` p ON p.id = l.product_id';
        $params = [];
        if ($searchTerm !== '') {
            $sql .= " WHERE l.fullname LIKE :search ESCAPE '!'";
            $params['search'] = SqlLike::contains($searchTerm);
        }

        $statement = $this->pdo->prepare($sql . ' ORDER BY l.created_at DESC, l.id DESC');
        $statement->execute($params);

        return $statement->fetchAll();
    }

    /** @param array<string, mixed> $data */
    public function create(array $data): int
    {
        $sql = 'INSERT INTO `leads` (`type`, `fullname`, `phone`, `email`, `description`, `product_id`, `status`)
                VALUES (:type, :fullname, :phone, :email, :description, :product_id, :status)';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':type' => $data['type'] ?? 'newsletter',
            ':fullname' => $data['fullname'] ?? '',
            ':phone' => $data['phone'] ?? '',
            ':email' => $data['email'] ?? null,
            ':description' => $data['description'] ?? null,
            ':product_id' => $data['product_id'] ?? null,
            ':status' => 'new',
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function updateStatus(int $id, string $status): bool
    {
        if (!in_array($status, ['new', 'contacted', 'closed'], true)) {
            return false;
        }
        $stmt = $this->pdo->prepare('UPDATE `leads` SET `status` = :status WHERE `id` = :id');
        return $stmt->execute([':status' => $status, ':id' => $id]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM `leads` WHERE `id` = :id');
        return $stmt->execute([':id' => $id]);
    }

    /** @param int[] $ids */
    public function deleteMany(array $ids): int
    {
        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $ids), static fn(int $id): bool => $id > 0)));
        if ($cleanIds === []) {
            return 0;
        }

        $placeholders = implode(', ', array_fill(0, count($cleanIds), '?'));
        $stmt = $this->pdo->prepare("DELETE FROM `leads` WHERE `id` IN ({$placeholders})");
        $stmt->execute($cleanIds);

        return $stmt->rowCount();
    }
}
