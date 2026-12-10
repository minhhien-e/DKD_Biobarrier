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
            'url' => SlugController::url($entity),
            'datePublished' => $this->publishedDate($entity->publishedAt),
            'publisher' => [
                '@type' => 'Organization',
                'name' => APP_NAME,
                'url' => APP_URL . '/',
            ],
        ], static fn($value) => $value !== null && $value !== '');
    }

    private function publishedDate(string $value): ?string
    {
        $value = trim($value);
        if (preg_match('/^(\d{1,2})\s+tháng\s+(\d{1,2}),\s*(\d{4})$/uiD', $value, $parts)) {
            $value = sprintf('%04d-%02d-%02d', (int) $parts[3], (int) $parts[2], (int) $parts[1]);
        }

        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $value, $parts)) {
            return null;
        }

        return checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]) ? $value : null;
    }
}
