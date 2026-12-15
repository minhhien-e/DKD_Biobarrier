<?php

class AdminNewsController extends AdminBaseController
{
    private AdminNewsRepositoryInterface $newsRepository;

    public function __construct(
        AdminNewsRepositoryInterface $newsRepository,
        private AdminSeoEditor $seoEditor,
        private NewsCategoryService $categoryService,
        private AdminNewsService $adminNewsService,
        private AdminBatchDeleteService $deleteService,
        private ContentTranslations $translations
    ) {
        parent::__construct();
        $this->newsRepository = $newsRepository;
    }

    public function index(): void
    {
        $search = $this->searchTerm();
        $rootId = $this->queryId('category_id');
        $roots = $this->categoryService->getRootCategoryTree();
        $categoryIds = $rootId === null ? null : ($roots[$rootId] ?? null)?->getSubtreeIds() ?? [];
        $this->renderAdmin('admin/news/index.php', [
            'pageTitle' => Translator::translate('admin_pages.news_title') . ' - ' . APP_NAME,
            'pageHeading' => Translator::translate('admin_pages.news'),
            'activeMenu' => 'news',
            'newsList' => $this->newsRepository->search($search, $categoryIds),
            'searchTerm' => $search,
            'searchLabel' => Translator::translate('admin_pages.news_search'),
            'listFilter' => AdminCategoryList::filter($roots, $rootId),
        ]);
    }

    public function create(): void
    {
        $this->renderAdmin('admin/news/form.php', [
            'pageTitle' => Translator::translate('admin_pages.news_create_title') . ' - ' . APP_NAME,
            'pageHeading' => Translator::translate('admin_pages.news_create'),
            'activeMenu' => 'news',
            'news' => null,
            ...$this->translations->formData(SeoSchemaType::News, sourceId: $this->queryId('translation_of')),
            'categoryTree' => $this->categoryService->getCategoryTree(),
        ]);
    }

    public function checkSlug(): void
    {
        $this->respondToSlugCheck(
            $this->adminNewsService->checkSlug($_GET['title'] ?? '', $_GET['slug'] ?? '', $this->queryId('id'), $this->selectedLanguageCode())
        );
    }

    public function store(): void
    {
        $this->verifyCsrf();
        $this->adminNewsService->saveForm($_POST, $_FILES);

        $this->flash('success', Translator::translate('admin_pages.news_added'));
        $this->redirect('/admin/news');
    }

    public function edit(string $id): void
    {
        $news = $this->newsRepository->findById((int) $id);
        if ($news === null) {
            $this->flash('error', Translator::translate('admin_pages.news_missing'));
            $this->redirect('/admin/news');
        }

        $this->renderAdmin('admin/news/form.php', [
            'pageTitle' => Translator::translate('admin_pages.news_edit_title') . ' - ' . APP_NAME,
            'pageHeading' => Translator::translate('admin_pages.news_edit'),
            'activeMenu' => 'news',
            'news' => $news,
            ...$this->translations->formData(SeoSchemaType::News, $news),
            'categoryTree' => $this->categoryService->getCategoryTree(),
            ...$this->seoEditor->viewData(SeoSchemaType::News, (string) $news->id, $news),
        ]);
    }

    public function update(string $id): void
    {
        $this->verifyCsrf();
        $this->adminNewsService->saveForm($_POST, $_FILES, (int) $id);

        $this->flash('success', Translator::translate('admin_pages.news_updated'));
        $this->redirect('/admin/news/edit/' . (int) $id);
    }

    public function delete(string $id): void
    {
        $this->verifyCsrf();
        $this->deleteService->delete('news', [$id]);
        $this->flash('success', Translator::translate('admin_pages.news_deleted'));
        $this->redirect('/admin/news');
    }
}
