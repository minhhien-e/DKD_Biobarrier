<?php

final class BreadcrumbService
{
    public function __construct(
        private Translator $translator,
        private ContentServiceInterface $content,
        private CategoryServiceInterface $categories,
        private NewsCategoryService $newsCategories
    ) {
    }

    public function navigationLabel(string $language): string
    {
        return $this->translator->get('breadcrumb.navigation', code: $language);
    }

    /** @return list<BreadcrumbItem> */
    public function build(SeoSchemaType $type, string $key, ?BaseEntity $entity, string $language): array
    {
        if ($type === SeoSchemaType::Page && $key === HOME_PAGE_KEY) {
            return [];
        }

        $trail = BreadcrumbTrail::make()
            ->add($this->translator->get('breadcrumb.home', code: $language), public_url('/', $language));

        $result = match ($type) {
            SeoSchemaType::Page => $this->addPage($trail, $key, $language),
            SeoSchemaType::Product => $entity instanceof Product ? $this->addCatalog($trail, $entity, $language) : null,
            SeoSchemaType::Category => $entity instanceof Category ? $this->addCatalog($trail, $entity, $language) : null,
            SeoSchemaType::News => $entity instanceof News ? $this->addNews($trail, $entity, $language) : null,
            SeoSchemaType::NewsCategory => $entity instanceof NewsCategory ? $this->addNews($trail, $entity, $language) : null,
        };

        return $result?->items() ?? [];
    }

    private function addPage(BreadcrumbTrail $trail, string $key, string $language): ?BreadcrumbTrail
    {
        $page = ContentSchema::schemaPages()[$key] ?? null;
        if ($page === null) {
            return null;
        }

        $section = $this->content->getSection($page['section'], $language);
        $title = $section?->isVisible ? trim($section->title) : '';
        $label = $title !== '' ? $title : $this->translator->get('breadcrumb.' . $page['breadcrumbLabel'], code: $language);

        return $trail->add($label, public_url($page['path'], $language));
    }

    private function addCatalog(BreadcrumbTrail $trail, Product|Category $entity, string $language): BreadcrumbTrail
    {
        $catalog = ContentSchema::schemaPages()['san-pham'];
        $categoryId = $entity instanceof Product ? $entity->getCategoryId() : $entity->parentId;
        $excludeId = $entity instanceof Category ? $entity->id : null;

        return $trail
            ->add($this->translator->get('breadcrumb.' . $catalog['breadcrumbLabel'], code: $language), public_url($catalog['path'], $language))
            ->addCategories($this->categories->getCategoryPath($categoryId, $language), $excludeId)
            ->add($entity->name, entity_url($entity));
    }

    private function addNews(BreadcrumbTrail $trail, News|NewsCategory $entity, string $language): BreadcrumbTrail
    {
        $categoryId = $entity instanceof News ? $entity->categoryId : $entity->parentId;
        $excludeId = $entity instanceof NewsCategory ? $entity->id : null;

        return $trail
            ->addCategories($this->newsCategories->getCategoryPath($categoryId, $language), $excludeId)
            ->add($entity instanceof News ? $entity->title : $entity->name, entity_url($entity));
    }
}
