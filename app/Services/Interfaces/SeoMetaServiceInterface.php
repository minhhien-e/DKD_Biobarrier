<?php

interface SeoMetaServiceInterface
{
    public function findByPageKey(string $key): ?SeoMeta;

    public function findForTarget(SeoSchemaType $type, string $key, ?string $legacyPath = null, ?BaseEntity $entity = null): ?SeoMeta;

    public function saveForTarget(SeoSchemaType $type, string $key, array $input): bool;

    /** @param SeoTarget[] $targets @return array<string, array<string, ?SeoMeta>> */
    public function findForTargets(array $targets): array;

    public function generateDefaultsForEntity(SeoSchemaType $type, BaseEntity $entity): bool;

    public function buildDefaults(SeoSchemaType $type, BaseEntity $entity): SeoMeta;
}
