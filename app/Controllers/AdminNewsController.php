<?php

class AdminNewsController extends AdminBaseController
{
    private AdminNewsRepositoryInterface $newsRepository;

    public function __construct(
        AdminNewsRepositoryInterface $newsRepository,
        private AdminSeoEditor $seoEditor,
        private NewsCategoryService $categoryService,
        private AdminNewsService $adminNewsService,
        private AdminBatchDeleteService $deleteService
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
            'pageTitle' => 'Quản lý Tin tức - ' . APP_NAME,
            'pageHeading' => 'Quản lý Tin tức / Blog',
            'activeMenu' => 'news',
            'newsList' => $this->newsRepository->search($search, $categoryIds),
            'searchTerm' => $search,
            'searchLabel' => 'Tiêu đề bài viết',
            'listFilter' => AdminCategoryList::filter($roots, $rootId),
        ]);
    }

    public function create(): void
    {
        $this->renderAdmin('admin/news/form.php', [
            'pageTitle' => 'Thêm Tin tức - ' . APP_NAME,
            'pageHeading' => 'Thêm bài viết mới',
            'activeMenu' => 'news',
            'news' => null,
            'categoryTree' => $this->categoryService->getCategoryTree(),
        ]);
    }

    public function checkSlug(): void
    {
        $this->respondToSlugCheck(
            $this->adminNewsService->checkSlug($_GET['title'] ?? '', $_GET['slug'] ?? '', $this->queryId('id'))
        );
    }

    public function store(): void
    {
        $this->verifyCsrf();
        $this->adminNewsService->saveForm($_POST, $_FILES);

        $this->flash('success', 'Đã thêm bài viết mới.');
        $this->redirect('/admin/news');
    }

    public function edit(string $id): void
    {
        $news = $this->newsRepository->findById((int) $id);
        if ($news === null) {
            $this->flash('error', 'Không tìm thấy bài viết.');
            $this->redirect('/admin/news');
        }

        $this->renderAdmin('admin/news/form.php', [
            'pageTitle' => 'Sửa Tin tức - ' . APP_NAME,
            'pageHeading' => 'Chỉnh sửa bài viết',
            'activeMenu' => 'news',
            'news' => $news,
            'categoryTree' => $this->categoryService->getCategoryTree(),
            ...$this->seoEditor->viewData(SeoSchemaType::News, (string) $news->id, $news),
        ]);
    }

    public function update(string $id): void
    {
        $this->verifyCsrf();
        $this->adminNewsService->saveForm($_POST, $_FILES, (int) $id);

        $this->flash('success', 'Đã cập nhật bài viết.');
        $this->redirect('/admin/news');
    }

    public function delete(string $id): void
    {
        $this->verifyCsrf();
        $this->deleteService->delete('news', [$id]);
        $this->flash('success', 'Đã xóa bài viết.');
        $this->redirect('/admin/news');
    }
}
