<?php

class NewsDetailController extends BaseController
{
    public function __construct(
        LayoutServiceInterface $layoutService,
        SeoMetaServiceInterface $seoMetaService,
        SeoSchemaService $seoSchemaService,
        private NewsServiceInterface $newsService
    ) {
        parent::__construct($layoutService, $seoMetaService, $seoSchemaService);
    }

    public function index(string $slug): void
    {
        $news = $this->newsService->getNewsBySlug(rawurldecode($slug));
        $this->render('news_detail.php', [
            'breadcrumbs' => [
                ['name' => 'Trang chủ', 'url' => APP_URL . '/'],
                ['name' => $news->title],
            ],
            'newsArticle' => $news,
        ], schemaEntity: $news, schemaType: SeoSchemaType::News);
    }
}
