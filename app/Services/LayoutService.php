<?php

class LayoutService implements LayoutServiceInterface
{
    private ContentServiceInterface $contentService;
    private CategoryServiceInterface $categoryService;

    public function __construct(
        ContentServiceInterface $contentService,
        CategoryServiceInterface $categoryService
    ) {
        $this->contentService = $contentService;
        $this->categoryService = $categoryService;
    }

    public function getLayoutData(): array
    {
        $companyInfo = $this->contentService->getSection('company_information');
        $navMenu = $this->contentService->getSection('navigation_menu');
        $menuItems = $navMenu ? $navMenu->getMeta('items', []) : [];

        $categoryChildren = array_map(
            fn(Category $cat) => ['url' => SlugController::url($cat), 'name' => $cat->name],
            $this->categoryService->getCategoriesWithProducts(10, 0)
        );

        foreach ($menuItems as &$item) {
            if (($item['dynamicChildren'] ?? null) === 'categories') {
                $item['children'] = $categoryChildren;
            }
        }
        unset($item);

        return [
            'companyInfo' => $companyInfo,
            'menuItems' => $menuItems,
        ];
    }
}
