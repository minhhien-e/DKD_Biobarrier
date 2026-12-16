<?php

final class ConditionResult
{
    public function __construct(
        public readonly string $conditionType,
        public readonly bool $valid,
        public readonly string $reason = ''
    ) {}

    public static function pass(string $conditionType): self
    {
        return new self($conditionType, true, '');
    }

    public static function fail(string $conditionType, string $reason): self
    {
        return new self($conditionType, false, $reason);
    }
}
