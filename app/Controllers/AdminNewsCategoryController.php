<?php

class AdminNewsCategoryController extends AdminBaseController
{
    public const PATH = '/admin/news-categories';

    public function __construct(
        private NewsCategoryRepository $repository,
        private NewsCategoryService $categoryService,
        private AdminCategoryService $adminCategoryService,
        private AdminCategorySlugService $slugService,
        private AdminBatchDeleteService $deleteService,
        private AdminSeoEditor $seoEditor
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
            'pageTitle' => 'Danh mục tin tức - ' . APP_NAME,
            'pageHeading' => 'Danh mục tin tức',
            'activeMenu' => 'news-categories',
            'categoryBasePath' => self::PATH,
            'categoryBulkEntity' => 'news_categories',
            ...$list,
            'searchTerm' => $search,
            'searchLabel' => 'Tên danh mục tin tức',
        ]);
    }

    public function create(): void
    {
        $this->renderForm(null);
    }

    public function checkSlug(): void
    {
        $this->respondToSlugCheck(
            $this->slugService->checkSlug($_GET['name'] ?? '', $_GET['slug'] ?? '', $this->queryId('id'), newsCategory: true)
        );
    }

    public function edit(string $id): void
    {
        $category = $this->repository->findById((int) $id);
        if ($category === null) {
            throw new NotFoundException('Danh mục tin tức', $id);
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
        $this->flash('success', 'Đã xóa danh mục tin tức.');
        $this->redirect(self::PATH);
    }

    private function renderForm(?NewsCategory $category): void
    {
        $heading = $category === null ? 'Thêm danh mục tin tức' : 'Chỉnh sửa danh mục tin tức';
        $this->renderAdmin('admin/categories/form.php', [
            'pageTitle' => $heading . ' - ' . APP_NAME,
            'pageHeading' => $heading,
            'activeMenu' => 'news-categories',
            'categoryBasePath' => self::PATH,
            'category' => $category,
            'categoryTree' => $this->categoryService->getCategoryTree(),
            ...($category === null ? [] : $this->seoEditor->viewData(SeoSchemaType::NewsCategory, (string) $category->id, $category)),
        ]);
    }

    private function save(?int $id = null): void
    {
        $this->verifyCsrf();
        $this->adminCategoryService->saveForm($_POST, $_FILES, $id, newsCategory: true);

        $this->flash('success', $id === null ? 'Đã thêm danh mục tin tức.' : 'Đã cập nhật danh mục tin tức.');
        $this->redirect(self::PATH);
    }
}
