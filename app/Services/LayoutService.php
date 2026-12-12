<?php

class LayoutService implements LayoutServiceInterface
{
    private ContentServiceInterface $contentService;
    private CategoryServiceInterface $categoryService;

    public function __construct(
        ContentServiceInterface $contentService,
        CategoryServiceInterface $categoryService,
        private LanguageService $languages,
        private ContentTranslations $translations
    ) {
        $this->contentService = $contentService;
        $this->categoryService = $categoryService;
    }

    public function getLayoutData(string $language = RequestLanguage::DEFAULT, ?BaseEntity $entity = null): array
    {
        $companyInfo = $this->contentService->getLocalizedSection('company_information', $language);
        $navMenu = $this->contentService->getLocalizedSection('navigation_menu', $language);
        $menuItems = $navMenu ? $navMenu->getMeta('items', []) : [];

        $categoryChildren = array_map(
            fn(Category $cat) => ['url' => entity_url($cat), 'name' => $cat->name],
            $this->categoryService->getCategoriesWithProducts(10, 0, $language)
        );

        foreach ($menuItems as &$item) {
            if (($item['dynamicChildren'] ?? null) === 'categories') {
                $item['children'] = $categoryChildren;
            }
        }
        unset($item);

        return [
            'language' => $language,
            'languages' => $this->languages->all(),
            'htmlLanguage' => RequestLanguage::htmlCode($language),
            'translationUrls' => $this->translations->urls($entity),
            'translationEntity' => $entity,
            'companyInfo' => $companyInfo,
            'menuItems' => $menuItems,
        ];
    }
}
