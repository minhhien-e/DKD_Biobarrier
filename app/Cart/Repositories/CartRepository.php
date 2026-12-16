<?php

final class CartRepository implements CartRepositoryInterface
{
    public function __construct(private PDO $pdo, private CartItemRepository $items) {}

    // All resolving writes run inside the caller's transaction. The upsert locks
    // the parent row even when the cart has no lines yet.
    public function customerCart(int $customerId): int
    {
        $stmt = $this->pdo->prepare('INSERT INTO carts (customer_id) VALUES (?)
            ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id)');
        $stmt->execute([$customerId]);
        return (int)$this->pdo->lastInsertId();
    }

    public function guestCart(string $token, bool $create = false, bool $lock = false): ?array
    {
        if ($token === '') {
            return null;
        }
        $hash = hash('sha256', $token);
        if ($create) {
            $insert = $this->pdo->prepare('INSERT INTO carts (guest_token_hash, expires_at)
                VALUES (UNHEX(?), NOW() + INTERVAL 30 DAY) ON DUPLICATE KEY UPDATE id=id');
            $insert->execute([$hash]);
        }
        $query = $this->pdo->prepare('SELECT id,status,expires_at <= NOW() AS expired FROM carts
            WHERE guest_token_hash=UNHEX(?) AND customer_id IS NULL' . ($lock ? ' FOR UPDATE' : ''));
        $query->execute([$hash]);
        return $query->fetch() ?: null;
    }

    public function finishGuest(int $id, bool $merged): void
    {
        $sql = $merged ? "status='merged', merged_at=NOW()" : "status='expired'";
        $stmt = $this->pdo->prepare("UPDATE carts SET $sql WHERE id=? AND customer_id IS NULL AND status='active'");
        $stmt->execute([$id]);
    }

    // Resolve either logged-in customer cart ("customer:<id>") or active guest cart token.
    public function lockCart(string $token): void
    {
        if (str_starts_with($token, 'customer:')) {
            $customerId = (int) substr($token, 9);
            if ($customerId > 0) {
                $this->customerCart($customerId);
            }
            return;
        }
        $this->guestCart($token, lock: true);
    }

    private function activeCartId(string $token): int
    {
        if (str_starts_with($token, 'customer:')) {
            $customerId = (int) substr($token, 9);
            return $customerId > 0 ? $this->customerCart($customerId) : 0;
        }
        $guest = $this->guestCart($token);
        return $guest && $guest['status'] === 'active' && !$guest['expired'] ? (int) $guest['id'] : 0;
    }

    public function findByCartToken(string $cartToken, string $language = RequestLanguage::DEFAULT): array
    {
        return $this->items->findByCartId($this->activeCartId($cartToken), $language, includeUnavailable: false);
    }

    public function clearCart(string $cartToken): bool
    {
        return $this->items->clearCart($this->activeCartId($cartToken));
    }

    public function findDefaultVariantGroupId(int $productGroupId): ?int
    {
        return $this->items->findDefaultVariantGroupId($productGroupId);
    }
}
