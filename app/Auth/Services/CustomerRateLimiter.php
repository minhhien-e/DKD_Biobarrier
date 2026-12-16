<?php

final class CustomerRateLimiter
{
    public function __construct(private PDO $pdo) {}

    /** Serialize checks and outcome updates across PHP workers on the same IP or email. */
    public function login(string $ip, string $email, callable $verify): ?Customer
    {
        $this->pruneExpired();
        return PdoTransaction::run($this->pdo, function () use ($ip, $email, $verify): ?Customer {
            $ipKey = $this->lockBucket('login-ip', $ip, 30);
            $emailKey = $this->lockBucket('login-email', $email, 10);
            $customer = $verify();
            if ($customer === null) {
                $update = $this->pdo->prepare('UPDATE customer_login_limits SET attempts = attempts + 1 WHERE client_key IN (?, ?)');
                $update->execute([$ipKey, $emailKey]);
            } else {
                $reset = $this->pdo->prepare('DELETE FROM customer_login_limits WHERE client_key = ?');
                $reset->execute([$emailKey]);
            }
            return $customer;
        });
    }

    public function countRegistration(string $ip): void
    {
        $this->pruneExpired();
        // Commit the quota even if registration later fails on a duplicate email.
        PdoTransaction::run($this->pdo, function () use ($ip): void {
            $key = $this->lockBucket('register-ip', $ip, 5);
            $update = $this->pdo->prepare('UPDATE customer_login_limits SET attempts = attempts + 1 WHERE client_key = ?');
            $update->execute([$key]);
        });
    }

    private function pruneExpired(): void
    {
        if (random_int(1, 100) === 1) {
            $this->pdo->exec('DELETE FROM customer_login_limits WHERE expires_at <= NOW() ORDER BY expires_at LIMIT 100');
        }
    }

    private function lockBucket(string $scope, string $identity, int $limit): string
    {
        $key = hash('sha256', $scope . ':' . $identity);
        $upsert = $this->pdo->prepare('INSERT INTO customer_login_limits (client_key, attempts, expires_at)
            VALUES (?, 0, NOW() + INTERVAL 10 MINUTE) ON DUPLICATE KEY UPDATE
            attempts = IF(expires_at <= NOW(), 0, attempts),
            expires_at = IF(expires_at <= NOW(), NOW() + INTERVAL 10 MINUTE, expires_at)');
        $upsert->execute([$key]);
        $read = $this->pdo->prepare('SELECT attempts, TIMESTAMPDIFF(SECOND, NOW(), expires_at) AS retry_after
            FROM customer_login_limits WHERE client_key = ?');
        $read->execute([$key]);
        $row = $read->fetch();
        if ((int)$row['attempts'] >= $limit) {
            throw new CustomerRateLimited(max(1, (int)$row['retry_after']));
        }
        return $key;
    }
}
