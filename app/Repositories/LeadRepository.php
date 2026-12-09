<?php

class LeadRepository implements LeadSubmissionRepositoryInterface, AdminLeadRepositoryInterface
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /** @return array<int, array<string, mixed>> */
    public function findAll(): array
    {
        $sql = 'SELECT l.*, p.name AS product_name
                FROM `leads` l
                LEFT JOIN `products` p ON p.id = l.product_id
                ORDER BY l.created_at DESC, l.id DESC';

        return $this->pdo->query($sql)->fetchAll();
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
}
