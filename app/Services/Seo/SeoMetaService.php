
<?php

class SeoMetaService implements SeoMetaServiceInterface
{
    public function __construct(
        private SeoMetaRepositoryInterface $repository,
        private SeoMetaDefaultsBuilder $defaultsBuilder,
        private SeoMetaValidator $validator
    ) {
    }

    public function findByPageKey(string $key): ?SeoMeta
    {
        $meta = $this->findForTarget(SeoSchemaType::Page, $key);
        return $meta?->isActive ? $meta : null;
    }

    public function findForTarget(
        SeoSchemaType $type,
        string $key,
        ?string $legacyPath = null,
        ?BaseEntity $entity = null
    ): ?SeoMeta {
        $meta = $this->repository->findForTarget($type, $key);

        if (
            $meta === null
            && $type !== SeoSchemaType::Page
            && $legacyPath !== null
            && $legacyPath !== ''
        ) {
            $meta = $this->repository->findForTarget(
                SeoSchemaType::Page,
                $legacyPath
            );
        }

        return $this->resolveEntry($meta, $type, $entity);
    }

    public function findForTargets(array $targets): array
    {
        $stored = $this->repository->findAllByTarget();
        $result = [];

        foreach ($targets as $target) {
            $type = $target->type->value;

            $meta = $stored[$type][$target->key]
                ?? $stored[SeoSchemaType::Page->value][$target->legacyKey() ?? '']
                ?? null;

            $result[$type][$target->key] = $this->resolveEntry(
                $meta,
                $target->type,
                $target->entity
            );
        }

        return $result;
    }

    private function resolveEntry(
        ?SeoMeta $meta,
        SeoSchemaType $type,
        ?BaseEntity $entity
    ): ?SeoMeta {
        if ($meta?->isGenerated && $entity !== null) {
            $defaults = $this->buildDefaults($type, $entity);
            $defaults->id = $meta->id;
            $defaults->isActive = $meta->isActive;

            return $defaults;
        }

        return $meta;
    }

    public function saveForTarget(
        SeoSchemaType $type,
        string $key,
        array $input
    ): bool {
        $data = $this->validator->validate($input);

        return $this->repository->saveForTarget($type, $key, $data);
    }

    public function generateDefaultsForEntity(
        SeoSchemaType $type,
        BaseEntity $entity
    ): bool {
        if ($entity->id === null) {
            return false;
        }

        $meta = $this->buildDefaults($type, $entity);

        return $this->repository->saveForTarget(
            $type,
            $meta->targetKey,
            [
                'title' => $meta->title,
                'description' => $meta->description,
                'canonical_url' => $meta->canonicalUrl,
                'robots' => $meta->robots,
                'og_title' => $meta->ogTitle,
                'og_description' => $meta->ogDescription,
                'og_image' => $meta->ogImage,
                'is_active' => 1,
                'is_generated' => 1,
            ]
        );
    }

    public function buildDefaults(
        SeoSchemaType $type,
        BaseEntity $entity
    ): SeoMeta {
        return $this->defaultsBuilder->build($type, $entity);
    }
}
