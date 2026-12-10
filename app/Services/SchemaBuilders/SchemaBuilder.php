<?php

/** @template T of BaseEntity */
interface SchemaBuilder
{
    public function getType(): SeoSchemaType;

    /**
     * @param T|null $entity
     * @return array<string, mixed>
     */
    public function build(?BaseEntity $entity, string $targetKey = ''): array;
}
