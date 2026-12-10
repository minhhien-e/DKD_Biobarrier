<?php

class AdminReviewController extends AdminBaseController
{
    private AdminReviewRepositoryInterface $reviewRepository;

    public function __construct(
        AdminReviewRepositoryInterface $reviewRepository,
        private ProductRepositoryInterface $productRepository,
        private AdminReviewService $adminReviewService,
        private AdminBatchDeleteService $deleteService
    ) {
        parent::__construct();
        $this->reviewRepository = $reviewRepository;
    }

    public function index(): void
    {
        $search = $this->searchTerm();
        $productId = $this->queryId('product_id');
        $products = array_column($this->productRepository->findAll(), 'name', 'id');
        $this->renderAdmin('admin/reviews/index.php', [
            'pageTitle' => 'Quản lý Đánh giá - ' . APP_NAME,
            'pageHeading' => 'Quản lý Đánh giá khách hàng',
            'activeMenu' => 'reviews',
            'reviews' => $this->reviewRepository->search($search, $productId),
            'searchTerm' => $search,
            'searchLabel' => 'Tên người đánh giá',
            'listFilter' => [
                'name' => 'product_id',
                'label' => 'Sản phẩm',
                'selected' => $productId,
                'options' => $products,
            ],
            'selectedProductId' => isset($products[$productId]) ? $productId : null,
        ]);
    }

    public function create(): void
    {
        $productId = $this->queryId('product_id');
        $products = $this->productRepository->findAll();
        $this->renderAdmin('admin/reviews/form.php', [
            'pageTitle' => 'Thêm Đánh giá - ' . APP_NAME,
            'pageHeading' => 'Thêm Đánh giá mới',
            'activeMenu' => 'reviews',
            'review' => null,
            'products' => $products,
            'selectedProductId' => in_array($productId, array_column($products, 'id'), true) ? $productId : null,
        ]);
    }

    public function store(): void
    {
        $this->verifyCsrf();
        $productId = $this->adminReviewService->saveForm($_POST, $_FILES);

        $this->flash('success', 'Đã thêm đánh giá mới.');
        $this->redirect($productId === null ? '/admin/reviews' : '/admin/reviews?product_id=' . $productId);
    }

    public function edit(string $id): void
    {
        $review = $this->reviewRepository->findById((int) $id);
        if ($review === null) {
            $this->flash('error', 'Không tìm thấy đánh giá.');
            $this->redirect('/admin/reviews');
        }

        $this->renderAdmin('admin/reviews/form.php', [
            'pageTitle' => 'Sửa Đánh giá - ' . APP_NAME,
            'pageHeading' => 'Chỉnh sửa Đánh giá',
            'activeMenu' => 'reviews',
            'review' => $review,
            'products' => $this->productRepository->findAll(),
        ]);
    }

    public function update(string $id): void
    {
        $this->verifyCsrf();
        $this->adminReviewService->saveForm($_POST, $_FILES, (int) $id);

        $this->flash('success', 'Đã cập nhật đánh giá.');
        $this->redirect('/admin/reviews');
    }

    public function delete(string $id): void
    {
        $this->verifyCsrf();
        $this->deleteService->delete('reviews', [$id]);
        $this->flash('success', 'Đã xóa đánh giá.');
        $this->redirect('/admin/reviews');
    }
}
