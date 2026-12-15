<?php

/**
 * Facade tương thích ngược, ủy quyền sang CurrencyConverter (giá gốc VND).
 */
final class Currency
{
    /** @return array{code: string, symbol: string, label: string, position: string, decimals: int, decimal_sep: string, thousands_sep: string, rate_from_vnd: float} */
    public static function forLanguage(?string $language): array
    {
        return CurrencyConverter::forLanguage($language);
    }

    public static function code(?string $language): string
    {
        return CurrencyConverter::code($language);
    }

    public static function format(float $amountVnd, ?string $language): string
    {
        return CurrencyConverter::formatFromVnd($amountVnd, $language);
    }

    public static function formatInput(float $amountVnd, ?string $language = null): string
    {
        return CurrencyConverter::formatVndInput($amountVnd);
    }

    public static function parseInput(string $raw, ?string $language = null): string
    {
        return CurrencyConverter::parseVndInput($raw);
    }
}
