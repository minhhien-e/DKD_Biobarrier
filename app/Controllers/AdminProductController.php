<?php

class AdminProductController extends AdminBaseController
{
    private AdminProductRepositoryInterface $productRepository;

    public function __construct(
        AdminProductRepositoryInterface $productRepository,
        private CategoryServiceInterface $categoryService,
        private AdminSeoEditor $seoEditor,
        private ReviewServiceInterface $reviewService,
        private AdminProductService $adminProductService,
        private AdminBatchDeleteService $deleteService
    ) {
        parent::__construct();
        $this->productRepository = $productRepository;
    }

    public function index(): void
    {
        $search = $this->searchTerm();
        $rootId = $this->queryId('category_id');
        $roots = $this->categoryService->getRootCategoryTree();
        $categoryIds = $rootId === null ? null : ($roots[$rootId] ?? null)?->getSubtreeIds() ?? [];
        $this->renderAdmin('admin/products/index.php', [
            'pageTitle' => 'Quản lý Sản phẩm - ' . APP_NAME,
            'pageHeading' => 'Quản lý Sản phẩm',
            'activeMenu' => 'products',
            'products' => $this->productRepository->search($search, $categoryIds),
            'searchTerm' => $search,
            'searchLabel' => 'Tên sản phẩm',
            'listFilter' => AdminCategoryList::filter($roots, $rootId),
        ]);
    }

    public function create(): void
    {
        $this->renderAdmin('admin/products/form.php', [
            'pageTitle' => 'Thêm Sản phẩm - ' . APP_NAME,
            'pageHeading' => 'Thêm Sản phẩm mới',
            'activeMenu' => 'products',
            'product' => null,
            'categoryTree' => $this->categoryService->getCategoryTree(),
        ]);
    }

    public function checkSlug(): void
    {
        $this->respondToSlugCheck(
            $this->adminProductService->checkSlug($_GET['name'] ?? '', $_GET['slug'] ?? '', $this->queryId('id'))
        );
    }

    public function store(): void
    {
        $this->verifyCsrf();
        $this->adminProductService->saveForm($_POST, $_FILES);

        $this->flash('success', 'Đã thêm sản phẩm mới.');
        $this->redirect('/admin/products');
    }

    public function edit(string $id): void
    {
        $product = $this->productRepository->findById((int) $id);
        if ($product === null) {
            $this->flash('error', 'Không tìm thấy sản phẩm.');
            $this->redirect('/admin/products');
        }

        $product->reviews = $this->reviewService->getProductReviews((int) $product->id);
        $this->renderAdmin('admin/products/form.php', [
            'pageTitle' => 'Sửa Sản phẩm - ' . APP_NAME,
            'pageHeading' => 'Chỉnh sửa Sản phẩm',
            'activeMenu' => 'products',
            'product' => $product,
            'categoryTree' => $this->categoryService->getCategoryTree(),
            ...$this->seoEditor->viewData(SeoSchemaType::Product, (string) $product->id, $product),
        ]);
    }

    public function update(string $id): void
    {
        $this->verifyCsrf();
        $this->adminProductService->saveForm($_POST, $_FILES, (int) $id);

        $this->flash('success', 'Đã cập nhật sản phẩm.');
        $this->redirect('/admin/products');
    }

    public function delete(string $id): void
    {
        $this->verifyCsrf();
        $this->deleteService->delete('products', [$id]);
        $this->flash('success', 'Đã xóa sản phẩm.');
        $this->redirect('/admin/products');
    }
}
