<?php

final class Currency
{
    /** @var array<string, array{code: string, symbol: string, label: string, position: string, decimals: int, decimal_sep: string, thousands_sep: string}> */
    private const MAP = [
        'vi' => [
            'code' => 'VND',
            'symbol' => 'đ',
            'label' => 'VNĐ',
            'position' => 'suffix',
            'decimals' => 0,
            'decimal_sep' => ',',
            'thousands_sep' => '.',
        ],
        'en' => [
            'code' => 'USD',
            'symbol' => '$',
            'label' => 'USD',
            'position' => 'prefix',
            'decimals' => 2,
            'decimal_sep' => '.',
            'thousands_sep' => ',',
        ],
        'ja' => [
            'code' => 'JPY',
            'symbol' => '¥',
            'label' => 'JPY',
            'position' => 'prefix',
            'decimals' => 0,
            'decimal_sep' => '.',
            'thousands_sep' => ',',
        ],
    ];

    /** @return array{code: string, symbol: string, label: string, position: string, decimals: int, decimal_sep: string, thousands_sep: string} */
    public static function forLanguage(?string $language): array
    {
        $key = strtolower(trim((string) $language));
        return self::MAP[$key] ?? self::MAP[RequestLanguage::DEFAULT];
    }

    /** @return array<string, array{code: string, symbol: string, label: string, position: string, decimals: int, decimal_sep: string, thousands_sep: string}> */
    public static function all(): array
    {
        return self::MAP;
    }

    public static function code(?string $language): string
    {
        return self::forLanguage($language)['code'];
    }

    public static function format(float $amount, ?string $language): string
    {
        $cfg = self::forLanguage($language);
        $formatted = number_format($amount, $cfg['decimals'], $cfg['decimal_sep'], $cfg['thousands_sep']);

        return $cfg['position'] === 'prefix'
            ? $cfg['symbol'] . $formatted
            : $formatted . ' ' . $cfg['symbol'];
    }

    public static function formatInput(float $amount, ?string $language): string
    {
        $cfg = self::forLanguage($language);
        if ($cfg['decimals'] === 0) {
            return number_format($amount, 0, $cfg['decimal_sep'], $cfg['thousands_sep']);
        }

        $formatted = number_format($amount, $cfg['decimals'], $cfg['decimal_sep'], $cfg['thousands_sep']);
        return rtrim(rtrim($formatted, '0'), $cfg['decimal_sep']);
    }

    public static function parseInput(string $raw, ?string $language): string
    {
        $cfg = self::forLanguage($language);
        $cleaned = trim(str_replace($cfg['thousands_sep'], '', $raw));

        if ($cfg['decimals'] === 0) {
            return preg_replace('/[^\d]/', '', $cleaned) ?? '';
        }

        if ($cfg['decimal_sep'] !== '.') {
            $cleaned = str_replace($cfg['decimal_sep'], '.', $cleaned);
        }

        $cleaned = preg_replace('/[^\d.]/', '', $cleaned) ?? '';
        $parts = explode('.', $cleaned, 3);
        if (count($parts) === 1) {
            return $parts[0];
        }

        return $parts[0] . '.' . substr($parts[1], 0, $cfg['decimals']);
    }
}
