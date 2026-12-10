<?php

interface SeoMetaRepositoryInterface
{
    public function findForTarget(SeoSchemaType $type, string $key): ?SeoMeta;

    /** @return array<string, array<string, SeoMeta>> */
    public function findAllByTarget(): array;

    public function saveForTarget(SeoSchemaType $type, string $key, array $data): bool;
}
