<?php

final class CustomerRepository
{
    public function __construct(private PDO $pdo) {}

    public function credentials(string $email): ?array
    {
        $query = $this->pdo->prepare('SELECT id, password_hash, full_name, status, session_version FROM customers WHERE email = ?');
        $query->execute([$email]);
        return $query->fetch() ?: null;
    }

    public function find(int $id): ?Customer
    {
        $query = $this->pdo->prepare('SELECT id, email, full_name, phone, status, session_version, created_at FROM customers WHERE id = ?');
        $query->execute([$id]);
        $row = $query->fetch();
        return $row ? Customer::fromRow($row) : null;
    }

    public function create(string $email, string $hash, string $name): Customer
    {
        $query = $this->pdo->prepare("INSERT INTO customers (email, password_hash, full_name, status) VALUES (?, ?, ?, 'active')");
        try {
            $query->execute([$email, $hash, $name]);
        } catch (PDOException $error) {
            if ((int)($error->errorInfo[1] ?? 0) === 1062 && preg_match("~for key '(?:customers[.])?email'~i", $error->errorInfo[2] ?? '')) {
                throw new DuplicateCustomerEmail('Email này đã được đăng ký.', previous: $error);
            }
            throw $error;
        }
        return new Customer((int)$this->pdo->lastInsertId(), $name, 'active', 1, $email);
    }

    public function updateProfile(int $customerId, string $fullName, string $phone): void
    {
        $stmt = $this->pdo->prepare('UPDATE customers SET full_name = ?, phone = ? WHERE id = ?');
        $stmt->execute([$fullName, $phone !== '' ? $phone : null, $customerId]);
    }

    /** @return array<int, array<string, mixed>> */
    public function listAddresses(int $customerId): array
    {
        try {
            $stmt = $this->pdo->prepare(
                'SELECT * FROM customer_addresses WHERE customer_id = ? ORDER BY is_default DESC, id DESC'
            );
            $stmt->execute([$customerId]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            if (($e->errorInfo[0] ?? '') === '42S02' || ($e->errorInfo[1] ?? 0) === 1146) {
                return [];
            }
            throw $e;
        }
    }

    /** @param array<string, mixed> $data */
    public function saveAddress(int $customerId, ?int $addressId, array $data): int
    {
        return PdoTransaction::run($this->pdo, function () use ($customerId, $addressId, $data): int {
            $countStmt = $this->pdo->prepare('SELECT COUNT(*) FROM customer_addresses WHERE customer_id = ?');
            $countStmt->execute([$customerId]);
            $isFirst = (int) $countStmt->fetchColumn() === 0;
            $isDefault = !empty($data['is_default']) || $isFirst ? 1 : 0;

            if ($isDefault === 1) {
                $this->pdo->prepare('UPDATE customer_addresses SET is_default = 0 WHERE customer_id = ?')
                    ->execute([$customerId]);
            }

            if ($addressId !== null && $addressId > 0) {
                $stmt = $this->pdo->prepare(
                    'UPDATE customer_addresses
                     SET recipient_name = ?, phone_country = ?, phone = ?, admin_address = ?, detail_address = ?, is_default = ?
                     WHERE id = ? AND customer_id = ?'
                );
                $stmt->execute([
                    $data['recipient_name'],
                    $data['phone_country'],
                    $data['phone'],
                    $data['admin_address'],
                    $data['detail_address'],
                    $isDefault,
                    $addressId,
                    $customerId,
                ]);
                return $addressId;
            }

            $stmt = $this->pdo->prepare(
                'INSERT INTO customer_addresses (customer_id, recipient_name, phone_country, phone, admin_address, detail_address, is_default)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $customerId,
                $data['recipient_name'],
                $data['phone_country'],
                $data['phone'],
                $data['admin_address'],
                $data['detail_address'],
                $isDefault,
            ]);
            return (int) $this->pdo->lastInsertId();
        });
    }

    public function setDefaultAddress(int $customerId, int $addressId): void
    {
        PdoTransaction::run($this->pdo, function () use ($customerId, $addressId): void {
            $this->pdo->prepare('UPDATE customer_addresses SET is_default = 0 WHERE customer_id = ?')->execute([$customerId]);
            $this->pdo->prepare('UPDATE customer_addresses SET is_default = 1 WHERE id = ? AND customer_id = ?')->execute([$addressId, $customerId]);
        });
    }

    public function deleteAddress(int $customerId, int $addressId): void
    {
        PdoTransaction::run($this->pdo, function () use ($customerId, $addressId): void {
            $this->pdo->prepare('DELETE FROM customer_addresses WHERE id = ? AND customer_id = ?')->execute([$addressId, $customerId]);
            // Ensure at least one remaining address is default
            $hasDefault = $this->pdo->prepare('SELECT COUNT(*) FROM customer_addresses WHERE customer_id = ? AND is_default = 1');
            $hasDefault->execute([$customerId]);
            if ((int) $hasDefault->fetchColumn() === 0) {
                $this->pdo->prepare(
                    'UPDATE customer_addresses SET is_default = 1 WHERE customer_id = ? ORDER BY id DESC LIMIT 1'
                )->execute([$customerId]);
            }
        });
    }
}
