<?php
class SeoMeta extends BaseEntity
{
    public function __construct(
        ?int $id = null,
        public string $targetKey = '',
        public string $title = '',
        public string $description = '',
        public string $canonicalUrl = '',
        public string $robots = 'index,follow',
        public string $ogTitle = '',
        public string $ogDescription = '',
        public string $ogImage = '',
        public bool $isActive = true,
        public SeoSchemaType $type = SeoSchemaType::Page,
        public bool $isGenerated = false
    ) {
        parent::__construct($id);
    }
}
