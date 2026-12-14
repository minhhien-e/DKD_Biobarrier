<?php

final readonly class SeoTarget
{
    public function __construct(
        public SeoSchemaType $type,
        public string $key,
        public string $label,
        public string $url,
        public string $editPath,
        public ?BaseEntity $entity = null
    ) {
    }

    public static function page(string $key): ?self
    {
        [$pageKey, $language] = ContentSchema::parsePageTargetKey($key);
        $page = ContentSchema::schemaPages()[$pageKey] ?? null;
        if ($page === null) {
            return null;
        }

        $editPath = '/admin/schema-page/' . $pageKey . ($language === RequestLanguage::DEFAULT ? '' : '?lang=' . rawurlencode($language));
        $label = $page['label'] . ($language === RequestLanguage::DEFAULT ? '' : ' (' . strtoupper($language) . ')');

        return new self(
            SeoSchemaType::Page,
            $key,
            $label,
            public_url($page['path'], $language),
            $editPath
        );
    }

    public static function entity(Product|Category|News|NewsCategory $entity): self
    {
        [$type, $section, $label] = match (true) {
            $entity instanceof Product => [SeoSchemaType::Product, 'products', $entity->name],
            $entity instanceof Category => [SeoSchemaType::Category, 'categories', $entity->name],
            $entity instanceof NewsCategory => [SeoSchemaType::NewsCategory, 'news-categories', $entity->name],
            $entity instanceof News => [SeoSchemaType::News, 'news', $entity->title],
        };
        return new self($type, (string) $entity->id, $label, entity_url($entity), "/admin/$section/edit/" . $entity->id, $entity);
    }

    public function legacyKey(): ?string
    {
        if ($this->entity === null || $this->entity instanceof NewsCategory
            || $this->entity->languageCode !== RequestLanguage::DEFAULT) {
            return null;
        }

        return $this->entity->slug;
    }

    public function defaults(): array
    {
        return SeoMetaResolver::buildDefaults($this->key, $this->entity) + ['canonicalUrl' => $this->url];
    }

    public function schemaAnchor(): string
    {
        return $this->type === SeoSchemaType::Product ? 'product-json-ld' : 'entity-json-ld';
    }
}
