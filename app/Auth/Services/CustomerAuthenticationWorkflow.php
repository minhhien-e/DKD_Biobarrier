<?php

final class CustomerAuthenticationWorkflow
{
    public function __construct(
        private CustomerAuthService $auth,
        private CustomerSession $session,
        private CartMergeService $merge
    ) {}

    public function register(string $name, string $email, string $password, string $ip): void
    {
        $this->auth->register($name, $email, $password, $ip);
        $this->afterAuthentication();
    }

    public function login(string $email, string $password, string $ip): bool
    {
        if (!$this->auth->login($email, $password, $ip)) {
            return false;
        }
        $this->afterAuthentication();
        return true;
    }

    private function afterAuthentication(): void
    {
        if (GuestCartCookie::readCartToken() !== '' && ($customer = $this->session->currentCustomer()) !== null) {
            $result = $this->merge->attempt($customer);
            if ($result->retry) {
                $_SESSION['cart_merge_pending'][$customer->id] = hash('sha256', GuestCartCookie::readCartToken());
            }
            $_SESSION['cart_warnings'][$customer->id] = $result->warnings;
        }
    }
}
