<?php

final class PromotionCondition
{
    public function __construct(
        public readonly ?int $id,
        public readonly string $type,
        public readonly array $config = []
    ) {}
}
