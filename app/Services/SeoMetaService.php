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

    public function findForTarget(SeoSchemaType $type, string $key, ?string $legacyPath = null): ?SeoMeta
    {
        $meta = $this->repository->findForTarget($type, $key);
        if ($meta === null && $type !== SeoSchemaType::Page && $legacyPath !== null && $legacyPath !== '') {
            return $this->repository->findForTarget(SeoSchemaType::Page, $legacyPath);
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
                throw new ValidationException('Metadata không hợp lệ.', [$field => "Tối đa {$limit} ký tự."]);
            }
            $data[$field] = trim($value);
        }

        foreach (['canonical_url' => 'URL chuẩn', 'og_image' => 'Ảnh chia sẻ'] as $field => $label) {
            if ($data[$field] !== '' && seo_absolute_url($data[$field], allowFragment: $field !== 'canonical_url') === null) {
                throw new ValidationException($label . ' không hợp lệ.', [$field => 'Nhập URL hợp lệ.']);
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

        [$name, $rawDescription, $rawImage, $url] = match (true) {
            $entity instanceof Product => [
                $entity->name,
                $entity->shortDescription !== '' ? $entity->shortDescription : $entity->getDescriptionText(),
                $entity->image,
                SlugController::url($entity),
            ],
            $entity instanceof Category => [
                $entity->name,
                $entity->description,
                $entity->image,
                SlugController::url($entity),
            ],
            $entity instanceof News => [
                $entity->title,
                $entity->description !== '' ? $entity->description : trim(strip_tags($entity->content)),
                $entity->image,
                SlugController::url($entity),
            ],
            default => ['', '', '', ''],
        };

        $name = trim($name);
        $title = $this->truncate($name !== '' ? $name . ' - ' . APP_NAME : APP_NAME, 255);
        $ogTitle = $this->truncate($name !== '' ? $name : APP_NAME, 255);
        $description = $this->truncate(trim((string) preg_replace('/\s+/', ' ', strip_tags($rawDescription))), 320);
        $canonicalUrl = seo_absolute_url($url, allowFragment: false) ?? '';
        $ogImage = $rawImage !== '' ? (seo_absolute_url($rawImage, allowFragment: true) ?? '') : '';

        return $this->saveForTarget($type, (string) $entity->id, [
            'title' => $title,
            'description' => $description,
            'canonical_url' => $this->truncate($canonicalUrl, 500),
            'robots' => 'index,follow',
            'og_title' => $ogTitle,
            'og_description' => $description,
            'og_image' => $this->truncate($ogImage, 500),
            'is_active' => '1',
        ]);
    }

    private function truncate(string $value, int $limit): string
    {
        return mb_strlen($value, 'UTF-8') > $limit
            ? rtrim(mb_substr($value, 0, $limit, 'UTF-8'))
            : $value;
    }
}
