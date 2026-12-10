<?php

interface SeoMetaServiceInterface
{
    public function findByPageKey(string $key): ?SeoMeta;

    public function findForTarget(SeoSchemaType $type, string $key, ?string $legacyPath = null): ?SeoMeta;

    public function saveForTarget(SeoSchemaType $type, string $key, array $input): bool;

    public function generateDefaultsForEntity(SeoSchemaType $type, BaseEntity $entity): bool;
}
