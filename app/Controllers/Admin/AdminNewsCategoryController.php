<?php

class AdminNewsCategoryController extends AdminBaseController
{
    public const PATH = '/admin/news-categories';

    public function __construct(
        private NewsCategoryRepository $repository,
        private NewsCategoryService $categoryService,
        private AdminCategoryService $adminCategoryService,
        private AdminCategorySlugService $slugService,
        private AdminBatchDeleteService $deleteService
    ) {
        parent::__construct();
    }

    public function index(): void
    {
        $search = $this->searchTerm();
        $rootId = $this->queryId('category_id');
        $list = AdminCategoryList::build(
            $this->categoryService->getCategoryTree(),
            $search,
            $rootId,
            $this->repository->search(...)
        );

        $this->renderAdmin('admin/categories/index.php', [
            'pageTitle' => Translator::translate('admin.news_categories') . ' - ' . APP_NAME,
            'pageHeading' => Translator::translate('admin.news_categories'),
            'activeMenu' => 'news-categories',
            'categoryBasePath' => self::PATH,
            'categoryBulkEntity' => 'news_categories',
            ...$list,
            'searchTerm' => $search,
            'searchLabel' => Translator::translate('admin_pages.news_category_search'),
        ]);
    }

    public function create(): void
    {
        $this->renderForm(null);
    }

    public function checkSlug(): void
    {
        $this->respondToSlugCheck(
            $this->slugService->checkSlug($_GET['name'] ?? '', $_GET['slug'] ?? '', $this->queryId('id'), newsCategory: true, language: $this->selectedLanguageCode())
        );
    }

    public function edit(string $id): void
    {
        $category = $this->repository->findById((int) $id);
        if ($category === null) {
            throw new NotFoundException(Translator::translate('admin.news_categories'), $id);
        }

        $this->renderForm($category);
    }

    public function store(): void
    {
        $this->save();
    }

    public function update(string $id): void
    {
        $this->save((int) $id);
    }

    public function delete(string $id): void
    {
        $this->verifyCsrf();
        $this->deleteService->delete('news_categories', [$id]);
        $this->flash('success', Translator::translate('admin_pages.news_category_deleted'));
        $this->redirect(self::PATH);
    }

    private function renderForm(?NewsCategory $category): void
    {
        $heading = $category === null ? Translator::translate('admin_pages.news_category_create') : Translator::translate('admin_pages.news_category_edit');
        $this->renderAdmin('admin/categories/form.php', [
            'pageTitle' => $heading . ' - ' . APP_NAME,
            'pageHeading' => $heading,
            'activeMenu' => 'news-categories',
            'categoryBasePath' => self::PATH,
            ...$this->adminCategoryService->formData($category, newsCategory: true,
                sourceId: $category === null ? $this->queryId('translation_of') : null),
        ]);
    }

    private function save(?int $id = null): void
    {
        $this->verifyCsrf();
        $this->adminCategoryService->saveForm($_POST, $_FILES, $id, newsCategory: true);

        $this->flash('success', $id === null ? Translator::translate('admin_pages.news_category_added') : Translator::translate('admin_pages.news_category_updated'));
        $this->redirect($id === null ? self::PATH : self::PATH . '/edit/' . $id);
    }
}
