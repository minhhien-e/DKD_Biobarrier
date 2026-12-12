<?php

class NewsCategoryController extends BaseController
{
    public function __construct(
        LayoutServiceInterface $layoutService,
        SeoMetaServiceInterface $seoMetaService,
        SeoSchemaService $seoSchemaService,
        private NewsCategoryRepository $categories,
        private NewsRepository $news,
        ?BreadcrumbService $breadcrumbService = null
    ) {
        parent::__construct($layoutService, $seoMetaService, $seoSchemaService, $breadcrumbService);
    }

    public function index(string $slug): void
    {
        $category = $this->categories->findBySlug(rawurldecode($slug), RequestLanguage::current());
        if ($category === null) {
            throw new NotFoundException(Translator::translate('admin.news_categories'), $slug);
        }

        $this->render('news_category.php', [
            'canonicalUrl' => entity_url($category),
            'newsCategory' => $category,
            'articles' => $this->news->search('', [$category->id], $category->languageCode),
        ], schemaEntity: $category, schemaType: SeoSchemaType::NewsCategory);
    }
}
