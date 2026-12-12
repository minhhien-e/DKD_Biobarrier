<?php

class SeoMetaService implements SeoMetaServiceInterface
{
    public function __construct(private SeoMetaRepositoryInterface $repository)
    {
    }

    public function findByPageKey(string $key): ?SeoMeta
    {
        $meta = $this->findForTarget(SeoSchemaType::Page, $key);

        return $meta?->isActive ? $meta : null;
    }

    public function findForTarget(SeoSchemaType $type, string $key, ?string $legacyPath = null, ?BaseEntity $entity = null): ?SeoMeta
    {
        $meta = $this->repository->findForTarget($type, $key);
        if ($meta === null && $type !== SeoSchemaType::Page && $legacyPath !== null && $legacyPath !== '') {
            $meta = $this->repository->findForTarget(SeoSchemaType::Page, $legacyPath);
        }

        return $this->resolveEntry($meta, $type, $entity);
    }

    public function findForTargets(array $targets): array
    {
        $stored = $this->repository->findAllByTarget();
        $result = [];
        foreach ($targets as $target) {
            $type = $target->type->value;
            $meta = $stored[$type][$target->key] ?? $stored[SeoSchemaType::Page->value][$target->legacyKey() ?? ''] ?? null;
            $result[$type][$target->key] = $this->resolveEntry($meta, $target->type, $target->entity);
        }
        return $result;
    }

    private function resolveEntry(?SeoMeta $meta, SeoSchemaType $type, ?BaseEntity $entity): ?SeoMeta
    {
        if ($meta?->isGenerated && $entity !== null) {
            $defaults = $this->buildDefaults($type, $entity);
            $defaults->id = $meta->id;
            $defaults->isActive = $meta->isActive;
            return $defaults;
        }

        return $meta;
    }

    public function saveForTarget(SeoSchemaType $type, string $key, array $input): bool
    {
        $limits = [
            'title' => 255,
            'description' => 320,
            'canonical_url' => 500,
            'robots' => 100,
            'og_title' => 255,
            'og_description' => 320,
            'og_image' => 500,
        ];
        $data = [];
        foreach ($limits as $field => $limit) {
            $value = $input[$field] ?? '';
            if (!is_string($value) || mb_strlen(trim($value), 'UTF-8') > $limit) {
                throw new ValidationException(Translator::translate('validation.invalid_metadata'), [
                    $field => Translator::translate('validation.max_length', ['limit' => $limit]),
                ]);
            }
            $data[$field] = trim($value);
        }

        foreach (['canonical_url' => 'admin.seo_canonical', 'og_image' => 'admin.seo_share_image'] as $field => $labelKey) {
            if ($data[$field] !== '' && seo_absolute_url($data[$field], allowFragment: $field !== 'canonical_url') === null) {
                throw new ValidationException(
                    Translator::translate('feedback.invalid_field', ['field' => Translator::translate($labelKey)]),
                    [$field => Translator::translate('validation.valid_url')]
                );
            }
        }

        $data['is_active'] = ($input['is_active'] ?? null) === '1' ? 1 : 0;

        return $this->repository->saveForTarget($type, $key, $data);
    }

    public function generateDefaultsForEntity(SeoSchemaType $type, BaseEntity $entity): bool
    {
        if ($entity->id === null) {
            return false;
        }

        $meta = $this->buildDefaults($type, $entity);
        return $this->repository->saveForTarget($type, $meta->targetKey, [
            'title' => $meta->title,
            'description' => $meta->description,
            'canonical_url' => $meta->canonicalUrl,
            'robots' => $meta->robots,
            'og_title' => $meta->ogTitle,
            'og_description' => $meta->ogDescription,
            'og_image' => $meta->ogImage,
            'is_active' => 1,
            'is_generated' => 1,
        ]);
    }

    public function buildDefaults(SeoSchemaType $type, BaseEntity $entity): SeoMeta
    {
        [$name, $rawDescription, $rawImage, $url] = match (true) {
            $entity instanceof Product => [
                $entity->name,
                $entity->shortDescription !== '' ? $entity->shortDescription : $entity->getDescriptionText(),
                $entity->image,
                entity_url($entity),
            ],
            $entity instanceof Category => [
                $entity->name,
                $entity->description,
                $entity->image,
                entity_url($entity),
            ],
            $entity instanceof NewsCategory => [
                $entity->name,
                SeoHead::defaults('', $entity)['metaDescription'],
                $entity->image,
                entity_url($entity),
            ],
            $entity instanceof News => [
                $entity->title,
                $entity->description !== '' ? $entity->description : trim(strip_tags($entity->content)),
                $entity->image,
                entity_url($entity),
            ],
            default => ['', '', '', ''],
        };

        $name = trim($name);
        $title = $this->truncate($name !== '' ? $name . ' - ' . APP_NAME : APP_NAME, 255);
        $ogTitle = $this->truncate($name !== '' ? $name : APP_NAME, 255);
        $description = $this->truncate(trim((string) preg_replace('/\s+/', ' ', strip_tags($rawDescription))), 320);
        $canonicalUrl = seo_absolute_url($url, allowFragment: false) ?? '';
        $ogImage = $rawImage !== '' ? (seo_absolute_url($rawImage, allowFragment: true) ?? '') : '';

        return new SeoMeta(
            targetKey: (string) $entity->id,
            title: $title,
            description: $description,
            canonicalUrl: $this->truncate($canonicalUrl, 500),
            ogTitle: $ogTitle,
            ogDescription: $description,
            ogImage: $this->truncate($ogImage, 500),
            type: $type,
            isGenerated: true
        );
    }

    private function truncate(string $value, int $limit): string
    {
        return mb_strlen($value, 'UTF-8') > $limit
            ? rtrim(mb_substr($value, 0, $limit, 'UTF-8'))
            : $value;
    }
}
