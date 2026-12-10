<?php

class SeoSchema
{
    public function __construct(
        public readonly int $id,
        public readonly SeoSchemaType $type,
        public readonly string $targetKey,
        public readonly string $jsonLd,
        public readonly bool $isActive
    ) {
    }
}
