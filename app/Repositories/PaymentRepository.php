<?php

class PaymentRepository
{
    public function __construct(private PDO $pdo) {}

    public function createCod(int $orderId): void
    {
        $stmt = $this->pdo->prepare("INSERT INTO payments(order_id,amount,method,status)
            SELECT id,total_amount,'cod','pending' FROM orders WHERE id=?");
        $stmt->execute([$orderId]);
    }

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM payments WHERE order_id=?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function change(int $id, string $status, ?string $reference = null): void
    {
        $stmt = $this->pdo->prepare('UPDATE payments SET status=?, transaction_code=COALESCE(?,transaction_code) WHERE order_id=?');
        $stmt->execute([$status,$reference,$id]);
    }
}
