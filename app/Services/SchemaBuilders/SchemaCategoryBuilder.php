<?php

/** @implements SchemaBuilder<Category> */
class SchemaCategoryBuilder implements SchemaBuilder
{
    public function getType(): SeoSchemaType
    {
        return SeoSchemaType::Category;
    }

    public function build(?BaseEntity $entity, string $targetKey = ''): array
    {
        if (!$entity instanceof Category) {
            throw new InvalidArgumentException('SchemaCategoryBuilder requires a Category.');
        }

        $document = array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'CollectionPage',
            'name' => $entity->name,
            'description' => $entity->description,
            'url' => SlugController::url($entity),
            'image' => seo_absolute_url($entity->image),
        ], static fn($value) => $value !== null && $value !== '');

        if ($entity->products !== []) {
            $items = [];
            foreach ($entity->products as $product) {
                $items[] = [
                    '@type' => 'ListItem',
                    'position' => count($items) + 1,
                    'name' => $product->name,
                    'url' => SlugController::url($product),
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
