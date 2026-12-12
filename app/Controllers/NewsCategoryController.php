<?php

class NewsCategoryController extends BaseController
{
    public function __construct(
        LayoutServiceInterface $layoutService,
        SeoMetaServiceInterface $seoMetaService,
        SeoSchemaService $seoSchemaService,
        private NewsCategoryRepository $categories,
        private NewsRepository $news
    ) {
        parent::__construct($layoutService, $seoMetaService, $seoSchemaService);
    }

    public function index(string $slug): void
    {
        $category = $this->categories->findBySlug(rawurldecode($slug));
        if ($category === null) {
            throw new NotFoundException('Danh mục tin tức', $slug);
        }

        $this->render('news_category.php', [
            'canonicalUrl' => entity_url($category),
            'breadcrumbs' => [
                ['name' => 'Trang chủ', 'url' => APP_URL . '/'],
                ['name' => $category->name],
            ],
            'newsCategory' => $category,
            'articles' => $this->news->search('', [$category->id]),
        ], schemaEntity: $category, schemaType: SeoSchemaType::NewsCategory);
    }
}
