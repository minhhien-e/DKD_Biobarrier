<?php

/** @implements SchemaBuilder<Category|NewsCategory> */
class SchemaCategoryBuilder implements SchemaBuilder
{
    public function __construct(private SeoSchemaType $type = SeoSchemaType::Category)
    {
    }

    public function getType(): SeoSchemaType
    {
        return $this->type;
    }

    public function build(?BaseEntity $entity, string $targetKey = ''): array
    {
        if (!$entity instanceof Category && !$entity instanceof NewsCategory) {
            throw new InvalidArgumentException('SchemaCategoryBuilder requires a category.');
        }

        $document = array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'CollectionPage',
            'name' => $entity->name,
            'description' => $entity->description,
            'url' => entity_url($entity),
            'image' => seo_absolute_url($entity->image),
        ], static fn($value) => $value !== null && $value !== '');

        if ($entity instanceof Category && $entity->products !== []) {
            $items = [];
            foreach ($entity->products as $product) {
                $items[] = [
                    '@type' => 'ListItem',
                    'position' => count($items) + 1,
                    'name' => $product->name,
                    'url' => entity_url($product),
                ];
            }

            $document['mainEntity'] = [
                '@type' => 'ItemList',
                'itemListElement' => $items,
            ];
        }

        return $document;
    }
}
