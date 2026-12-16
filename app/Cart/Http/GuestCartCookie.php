<?php

final class GuestCartCookie
{
    private const COOKIE_NAME = 'dkd_cart_token';
    private const COOKIE_TTL = 2592000; // 30 days

    public static function readCartToken(): string
    {
        $token = $_COOKIE[self::COOKIE_NAME] ?? '';
        return is_string($token) && preg_match('/^[a-f0-9]{32,64}$/', $token) ? $token : '';
    }

    public static function ensureCartToken(): string
    {
        $token = self::readCartToken();
        if ($token !== '') {
            return $token;
        }

        $token = bin2hex(random_bytes(32));
        setcookie(self::COOKIE_NAME, $token, [
            'expires' => time() + self::COOKIE_TTL,
            'path' => '/',
            'httponly' => true,
            'secure' => session_get_cookie_params()['secure'],
            'samesite' => 'Lax',
        ]);
        $_COOKIE[self::COOKIE_NAME] = $token;

        return $token;
    }

    public static function forget(): void
    {
        setcookie(self::COOKIE_NAME, '', [
            'expires' => time() - 3600, 'path' => '/', 'httponly' => true,
            'secure' => session_get_cookie_params()['secure'], 'samesite' => 'Lax',
        ]);
        unset($_COOKIE[self::COOKIE_NAME]);
    }
}
