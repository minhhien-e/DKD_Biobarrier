<?php

/** @implements SchemaBuilder<Product> */
class SchemaProductBuilder implements SchemaBuilder
{
    public function getType(): SeoSchemaType
    {
        return SeoSchemaType::Product;
    }

    public function build(?BaseEntity $entity, string $targetKey = ''): array
    {
        if (!$entity instanceof Product) {
            throw new InvalidArgumentException('SchemaProductBuilder requires a Product.');
        }

        $url = entity_url($entity);
        $images = array_values(array_filter(array_map('seo_absolute_url', $entity->gallery ?: [$entity->image])));

        $document = array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $entity->name,
            'description' => $entity->shortDescription,
            'url' => $url,
            'image' => $images,
            'category' => $entity->categoryName,
            'brand' => ['@type' => 'Brand', 'name' => APP_NAME],
            'sku' => $entity->group->sku,
        ], static fn($value) => $value !== '' && $value !== []);

        if ($entity->price > 0) {
            $currency = Currency::forLanguage($entity->languageCode);
            $document['offers'] = [
                '@type' => 'Offer',
                'url' => $url,
                'price' => number_format($entity->price, $currency['decimals'], '.', ''),
                'priceCurrency' => $currency['code'],
            ];
        }

        $summary = $entity->getReviewSummary();
        if ($summary !== null) {
            $document['aggregateRating'] = [
                '@type' => 'AggregateRating',
                'bestRating' => 5,
                'worstRating' => 1,
            ] + $summary;
        }

        if ($entity->reviews !== []) {
            $document['review'] = array_map(static fn(Review $review): array => [
                '@type' => 'Review',
                'author' => ['@type' => 'Person', 'name' => trim($review->author)],
                'reviewBody' => $review->getContentText(),
                'reviewRating' => [
                    '@type' => 'Rating',
                    'ratingValue' => $review->rating,
                    'bestRating' => 5,
                    'worstRating' => 1,
                ],
            ], $entity->reviews);
        }

        return $document;
    }
}
