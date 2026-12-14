
<?php

class SeoMetaDefaultsBuilder
{
    public function build(SeoSchemaType $type, BaseEntity $entity): SeoMeta
    {
        [$name, $rawDescription, $rawImage, $url] = match (true) {
            $entity instanceof Product => [
                $entity->name,
                $entity->shortDescription !== ''
                    ? $entity->shortDescription
                    : $entity->getDescriptionText(),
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
                SeoMetaResolver::buildDefaults('', $entity)['metaDescription'],
                $entity->image,
                entity_url($entity),
            ],

            $entity instanceof News => [
                $entity->title,
                $entity->description !== ''
                    ? $entity->description
                    : trim(strip_tags($entity->content)),
                $entity->image,
                entity_url($entity),
            ],

            default => ['', '', '', ''],
        };

        $name = trim($name);

        $title = $this->truncate(
            $name !== '' ? $name . ' - ' . APP_NAME : APP_NAME,
            255
        );

        $ogTitle = $this->truncate(
            $name !== '' ? $name : APP_NAME,
            255
        );

        $description = $this->truncate(
            trim((string) preg_replace(
                '/\s+/',
                ' ',
                strip_tags($rawDescription)
            )),
            320
        );

        $canonicalUrl = seo_absolute_url($url, allowFragment: false) ?? '';

        $ogImage = $rawImage !== ''
            ? (seo_absolute_url($rawImage, allowFragment: true) ?? '')
            : '';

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
