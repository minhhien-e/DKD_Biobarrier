<?php

class HomeController extends BaseController
{
    private ContentServiceInterface $contentService;
    private CategoryServiceInterface $categoryService;
    private ReviewServiceInterface $reviewService;
    private NewsServiceInterface $newsService;

    public function __construct(
        LayoutServiceInterface $layoutService,
        SeoMetaServiceInterface $seoMetaService,
        ContentServiceInterface $contentService,
        CategoryServiceInterface $categoryService,
        ReviewServiceInterface $reviewService,
        NewsServiceInterface $newsService,
        ?SeoSchemaService $seoSchemaService = null,
        ?BreadcrumbService $breadcrumbService = null
    ) {
        parent::__construct($layoutService, $seoMetaService, $seoSchemaService, $breadcrumbService);
        $this->contentService = $contentService;
        $this->categoryService = $categoryService;
        $this->reviewService = $reviewService;
        $this->newsService = $newsService;
    }

    public function index(): void
    {
        $language = RequestLanguage::current();
        $this->render('home/index.php', [
            'banner' => $this->contentService->getLocalizedSection('hero_banner', $language),
            'about' => $this->contentService->getLocalizedSection('about_us', $language),
            'skinCategories' => $this->categoryService->getCategoriesWithProducts(3, 2, $language),
            'skinCare' => $this->contentService->getLocalizedSection('skin_care_values', $language),
            'register' => $this->contentService->getLocalizedSection('newsletter_register', $language),
            'patents' => $this->contentService->getLocalizedSection('patents', $language),
            'blogs' => $this->newsService->getLatestNews(3, $language),
            'reviews' => $this->reviewService->getReviews(4),
        ], pageKey: HOME_PAGE_KEY);
    }
}
