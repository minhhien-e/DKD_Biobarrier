<?php

class NewsDetailController extends BaseController
{
    public function __construct(
        LayoutServiceInterface $layoutService,
        SeoMetaServiceInterface $seoMetaService,
        SeoSchemaService $seoSchemaService,
        private NewsServiceInterface $newsService,
        ?BreadcrumbService $breadcrumbService = null
    ) {
        parent::__construct($layoutService, $seoMetaService, $seoSchemaService, $breadcrumbService);
    }

    public function index(string $slug): void
    {
        $news = $this->newsService->getNewsBySlug(rawurldecode($slug), RequestLanguage::current());
        $this->render('news_detail.php', [
            'newsArticle' => $news,
        ], schemaEntity: $news, schemaType: SeoSchemaType::News);
    }
}
