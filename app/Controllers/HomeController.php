<?php

class HomeController extends BaseController
{
    private ContentServiceInterface $contentService;
    private CategoryServiceInterface $categoryService;
    private ReviewServiceInterface $reviewService;
    private NewsServiceInterface $newsService;

    public function __construct(
        LayoutServiceInterface $layoutService,
        ContentServiceInterface $contentService,
        CategoryServiceInterface $categoryService,
        ReviewServiceInterface $reviewService,
        NewsServiceInterface $newsService
    ) {
        parent::__construct($layoutService);
        $this->contentService = $contentService;
        $this->categoryService = $categoryService;
        $this->reviewService = $reviewService;
        $this->newsService = $newsService;
    }

    public function index(): void
    {
        $this->render('home/index.php', [
            'structuredData' => [
                '@context' => 'https://schema.org', '@type' => 'Organization',
                'name' => APP_NAME, 'url' => APP_URL,
            ],
            'metaDescription' => APP_NAME . ' - giải pháp chăm sóc và bảo vệ làn da chuyên sâu.',
            'banner' => $this->contentService->getSection('hero_banner'),
            'about' => $this->contentService->getSection('about_us'),
            'skinCategories' => $this->categoryService->getCategoriesWithProducts(3, 2),
            'skinCare' => $this->contentService->getSection('skin_care_values'),
            'register' => $this->contentService->getSection('newsletter_register'),
            'patents' => $this->contentService->getSection('patents'),
            'blogs' => $this->newsService->getLatestNews(3),
            'reviews' => $this->reviewService->getReviews(4),
        ]);
    }
}
