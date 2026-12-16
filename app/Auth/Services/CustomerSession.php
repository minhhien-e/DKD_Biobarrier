<?php

final class CustomerSession
{
    public function __construct(private CustomerRepository $customers) {}

    public function open(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE && !session_start()) {
            throw new RuntimeException('Cannot open customer session.');
        }
    }

    public function csrf(): string
    {
        return $_SESSION['customer_csrf'] ??= bin2hex(random_bytes(32));
    }

    public function acceptsCsrf(mixed $token): bool
    {
        return is_string($token) && hash_equals($this->csrf(), $token);
    }

    public function establish(Customer $customer): void
    {
        $this->open();
        if (!session_regenerate_id(true)) {
            throw new RuntimeException('Cannot rotate customer session.');
        }
        unset($_SESSION['customer_csrf']);
        $_SESSION['customer_auth'] = [
            'id' => $customer->id,
            'version' => $customer->sessionVersion,
            'expires' => time() + 7200,
        ];
    }

    public function currentCustomer(): ?Customer
    {
        $this->open();
        $data = $_SESSION['customer_auth'] ?? null;
        if ($data === null) {
            return null;
        }
        $customer = is_int($data['id'] ?? null) ? $this->customers->find($data['id']) : null;
        if ($customer?->status === 'active' && $customer->sessionVersion === ($data['version'] ?? null)
            && ($data['expires'] ?? 0) > time()) {
            return $customer;
        }
        $this->invalidate();
        return null;
    }

    public function invalidate(): void
    {
        unset($_SESSION['customer_auth'], $_SESSION['customer_csrf'], $_SESSION['customer_return']);
    }

    public function rememberDestination(mixed $path): void
    {
        if (!is_string($path) || !str_starts_with($path, '/') || str_starts_with($path, '//')) {
            return;
        }
        $origin = parse_url(APP_URL);
        $url = $origin['scheme'] . '://' . $origin['host']
            . (isset($origin['port']) ? ':' . $origin['port'] : '') . $path;
        if ($this->validDestination($url)) {
            $_SESSION['customer_return'] = $url;
        }
    }

    public function takeDestination(): string
    {
        $url = $_SESSION['customer_return'] ?? '';
        unset($_SESSION['customer_return']);
        return $this->validDestination($url) ? $url : public_url();
    }

    private function validDestination(string $url): bool
    {
        if (local_referer_url($url) === null) {
            return false;
        }
        $path = rawurldecode(parse_url($url, PHP_URL_PATH) ?? '/');
        $route = RequestLanguage::routePath(normalize_request_path($path));
        return !in_array(rtrim($route, '/'), ['/dang-nhap', '/dang-ky'], true);
    }
}
