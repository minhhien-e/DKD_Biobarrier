<?php

class SqlLike
{
    public static function contains(string $text): string
    {
        return '%' . strtr($text, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
    }

    /** The expression is trusted SQL. Bind the search pattern as a positional parameter. */
    public static function match(string $expression, bool $accentSensitive = false): string
    {
        $collation = $accentSensitive ? 'utf8mb4_0900_as_ci' : 'utf8mb4_unicode_ci';
        return "CONVERT(($expression) USING utf8mb4) COLLATE $collation LIKE ? ESCAPE '!'";
    }

    /** @param string[] $expressions Trusted SQL expressions, one positional parameter per expression. */
    public static function any(array $expressions, bool $accentSensitive = false): string
    {
        return '(' . implode(' OR ', array_map(
            static fn(string $expression): string => self::match($expression, $accentSensitive),
            $expressions
        )) . ')';
    }
}
