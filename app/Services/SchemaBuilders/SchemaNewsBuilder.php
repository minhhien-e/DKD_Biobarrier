<?php

/** @implements SchemaBuilder<News> */
class SchemaNewsBuilder implements SchemaBuilder
{
    public function getType(): SeoSchemaType
    {
        return SeoSchemaType::News;
    }

    public function build(?BaseEntity $entity, string $targetKey = ''): array
    {
        if (!$entity instanceof News) {
            throw new InvalidArgumentException('SchemaNewsBuilder requires a News article.');
        }

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Article',
            'headline' => $entity->title,
            'description' => $entity->description,
            'image' => seo_absolute_url($entity->image),
            'url' => entity_url($entity),
            'datePublished' => $entity->getPublishedDate(),
            'publisher' => [
                '@type' => 'Organization',
                'name' => APP_NAME,
                'url' => APP_URL . '/',
            ],
        ], static fn($value) => $value !== null && $value !== '');
    }
}
