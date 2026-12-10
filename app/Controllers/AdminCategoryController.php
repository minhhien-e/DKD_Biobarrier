<?php

class AdminCategoryController extends AdminBaseController
{
    private AdminCategoryRepositoryInterface $categoryRepository;

    public function __construct(
        AdminCategoryRepositoryInterface $categoryRepository,
        private ProductRepositoryInterface $productRepository,
        private AdminSeoEditor $seoEditor,
        private CategoryServiceInterface $categoryService,
        private AdminCategorySlugService $slugService,
        private AdminCategoryService $adminCategoryService,
        private AdminBatchDeleteService $deleteService
    ) {
        parent::__construct();
        $this->categoryRepository = $categoryRepository;
    }

    public function index(): void
    {
        $search = $this->searchTerm();
        $rootId = $this->queryId('category_id');
        $list = AdminCategoryList::build(
            $this->categoryService->getCategoryTree(),
            $search,
            $rootId,
            $this->categoryRepository->search(...)
        );
        $this->renderAdmin('admin/categories/index.php', [
            'pageTitle' => 'Quản lý Danh mục - ' . APP_NAME,
            'pageHeading' => 'Quản lý Danh mục',
            'activeMenu' => 'categories',
            ...$list,
            'searchTerm' => $search,
            'searchLabel' => 'Tên danh mục',
        ]);
    }

    public function create(): void
    {
        $this->renderAdmin('admin/categories/form.php', [
            'pageTitle' => 'Thêm Danh mục - ' . APP_NAME,
            'pageHeading' => 'Thêm Danh mục mới',
            'activeMenu' => 'categories',
            'category' => null,
            'categoryTree' => $this->categoryService->getCategoryTree(),
        ]);
    }

    public function checkSlug(): void
    {
        $this->respondToSlugCheck(
            $this->slugService->checkSlug($_GET['name'] ?? '', $_GET['slug'] ?? '', $this->queryId('id'))
        );
    }

    public function store(): void
    {
        $this->verifyCsrf();
        $this->adminCategoryService->saveForm($_POST, $_FILES);

        $this->flash('success', 'Đã thêm danh mục mới.');
        $this->redirect('/admin/categories');
    }

    public function edit(string $id): void
    {
        $category = $this->categoryRepository->findById((int) $id);
        if ($category === null) {
            $this->flash('error', 'Không tìm thấy danh mục.');
            $this->redirect('/admin/categories');
        }

        $category->products = $this->productRepository->findByCategoryId((int) $category->id);
        $this->renderAdmin('admin/categories/form.php', [
            'pageTitle' => 'Sửa Danh mục - ' . APP_NAME,
            'pageHeading' => 'Chỉnh sửa Danh mục',
            'activeMenu' => 'categories',
            'category' => $category,
            'categoryTree' => $this->categoryService->getCategoryTree(),
            ...$this->seoEditor->viewData(SeoSchemaType::Category, (string) $category->id, $category),
        ]);
    }

    public function update(string $id): void
    {
        $this->verifyCsrf();
        $this->adminCategoryService->saveForm($_POST, $_FILES, (int) $id);

        $this->flash('success', 'Đã cập nhật danh mục.');
        $this->redirect('/admin/categories');
    }

    public function delete(string $id): void
    {
        $this->verifyCsrf();
        $this->deleteService->delete('categories', [$id]);
        $this->flash('success', 'Đã xóa danh mục.');
        $this->redirect('/admin/categories');
    }
}
