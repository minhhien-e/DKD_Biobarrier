<?php
class SeoMeta extends BaseEntity
{
    public function __construct(
        ?int $id = null,
        public string $pageKey = '',
        public string $title = '',
        public string $description = '',
        public string $keywords = '',
        public string $canonicalUrl = '',
        public string $robots = 'index,follow',
        public string $ogTitle = '',
        public string $ogDescription = '',
        public string $ogImage = '',
        public bool $isActive = true
    ) {
        parent::__construct($id);
    }
}
