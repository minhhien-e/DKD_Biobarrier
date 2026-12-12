<?php

class NewsDetailController extends BaseController
{
    public function __construct(
        LayoutServiceInterface $layoutService,
        SeoMetaServiceInterface $seoMetaService,
        SeoSchemaService $seoSchemaService,
        private NewsServiceInterface $newsService,
        private NewsCategoryRepository $categories
    ) {
        parent::__construct($layoutService, $seoMetaService, $seoSchemaService);
    }

    public function index(string $slug): void
    {
        $news = $this->newsService->getNewsBySlug(rawurldecode($slug));
        $category = $news->categoryId === null ? null : $this->categories->findById($news->categoryId);
        $this->render('news_detail.php', [
            'breadcrumbs' => [
                ['name' => 'Trang chủ', 'url' => APP_URL . '/'],
                ...($category === null ? [] : [['name' => $category->name, 'url' => entity_url($category)]]),
                ['name' => $news->title],
            ],
            'newsArticle' => $news,
        ], schemaEntity: $news, schemaType: SeoSchemaType::News);
    }
}
