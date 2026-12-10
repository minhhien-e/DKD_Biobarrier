<?php

interface SeoMetaRepositoryInterface
{
    public function findForTarget(SeoSchemaType $type, string $key): ?SeoMeta;

    public function saveForTarget(SeoSchemaType $type, string $key, array $data): bool;
}
