<?php

/**
 * Chuyển đổi và định dạng hiển thị tiền tệ từ giá gốc VND theo ngôn ngữ.
 * Chỉ dùng cho mục đích HIỂN THỊ; mọi tính toán và lưu trữ Backend đều dùng VND.
 */
final class CurrencyConverter
{
    /** @var array<string, mixed>|null */
    private static ?array $config = null;

    /** @return array<string, mixed> */
    private static function config(): array
    {
        if (self::$config === null) {
            self::$config = require CONFIG_PATH . '/currency.php';
        }
        return self::$config;
    }

    /** @return array{code: string, symbol: string, label: string, position: string, decimals: int, decimal_sep: string, thousands_sep: string, rate_from_vnd: float} */
    public static function forLanguage(?string $language): array
    {
        $currencies = self::config()['currencies'];
        $key = strtolower(trim((string) $language));
        return $currencies[$key] ?? $currencies[RequestLanguage::DEFAULT];
    }

    public static function isBaseLanguage(?string $language): bool
    {
        return self::forLanguage($language)['code'] === (self::config()['base_currency'] ?? 'VND');
    }

    public static function code(?string $language): string
    {
        return self::forLanguage($language)['code'];
    }

    /**
     * Quy đổi số tiền VND sang tiền tệ hiển thị của ngôn ngữ (đã làm tròn theo decimals).
     */
    public static function convertFromVnd(float $amountVnd, ?string $language): float
    {
        $cfg = self::forLanguage($language);
        $converted = $amountVnd * (float) $cfg['rate_from_vnd'];
        return round($converted, (int) $cfg['decimals']);
    }

    /**
     * Định dạng hiển thị từ giá gốc VND sang tiền tệ của ngôn ngữ.
     */
    public static function formatFromVnd(float $amountVnd, ?string $language): string
    {
        $cfg = self::forLanguage($language);
        $converted = self::convertFromVnd($amountVnd, $language);
        $formatted = number_format($converted, $cfg['decimals'], $cfg['decimal_sep'], $cfg['thousands_sep']);

        return $cfg['position'] === 'prefix'
            ? $cfg['symbol'] . $formatted
            : $formatted . ' ' . $cfg['symbol'];
    }

    /**
     * Định dạng giá gốc VND (luôn là VNĐ, không quy đổi).
     */
    public static function formatVnd(float $amountVnd): string
    {
        return number_format(round($amountVnd), 0, ',', '.') . ' đ';
    }

    /**
     * Định dạng giá gốc VND cho ô input trong Admin (VD: 450.000).
     */
    public static function formatVndInput(float $amountVnd): string
    {
        return number_format(round($amountVnd), 0, ',', '.');
    }

    /**
     * Parse chuỗi nhập tiền VND từ Admin về số thuần (VD: "450.000" -> "450000").
     */
    public static function parseVndInput(string $raw): string
    {
        return preg_replace('/[^\d]/', '', $raw) ?? '';
    }
}
