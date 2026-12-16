<?php

final class CartMergeResult
{
    public function __construct(
        public readonly bool $merged,
        public readonly array $warnings = [],
        public readonly bool $retry = false
    ) {}
}
