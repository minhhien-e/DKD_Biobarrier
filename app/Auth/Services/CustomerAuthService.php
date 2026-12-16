<?php

final class CustomerAuthService
{
    // A valid bcrypt digest with the same work factor used for customer passwords.
    private const DUMMY_HASH = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';

    public function __construct(
        private CustomerRepository $customers,
        private CustomerSession $session,
        private CustomerRateLimiter $limiter,
        private PDO $pdo
    ) {}

    public function register(string $name, string $email, string $password, string $ip): void
    {
        $email = self::normalizeEmail($email);
        $this->limiter->countRegistration($ip);
        $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 10]);
        try {
            PdoTransaction::run($this->pdo, function () use ($email, $hash, $name): void {
                $customer = $this->customers->create($email, $hash, $name);
                $this->session->establish($customer);
            });
        } catch (Throwable $error) {
            if (!$error instanceof DuplicateCustomerEmail) {
                $this->session->invalidate();
            }
            throw $error;
        }
    }

    public function login(string $email, string $password, string $ip): bool
    {
        $email = self::normalizeEmail($email);
        $customer = $this->limiter->login($ip, $email, function () use ($email, $password): ?Customer {
            $row = $this->customers->credentials($email);
            $valid = password_verify($password, $row['password_hash'] ?? self::DUMMY_HASH);
            return $valid && $row !== null && $row['status'] === 'active' ? Customer::fromRow($row) : null;
        });
        if ($customer === null) {
            return false;
        }
        $this->session->establish($customer);
        return true;
    }

    private static function normalizeEmail(string $email): string
    {
        return strtolower(trim($email));
    }
}
