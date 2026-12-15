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
            'pageTitle' => Translator::translate('admin_pages.reviews_title') . ' - ' . APP_NAME,
            'pageHeading' => Translator::translate('admin_pages.reviews'),
            'activeMenu' => 'reviews',
            'reviews' => $this->reviewRepository->search($search, $productId),
            'searchTerm' => $search,
            'searchLabel' => Translator::translate('admin_pages.review_search'),
            'listFilter' => [
                'name' => 'product_id',
                'label' => Translator::translate('admin.products'),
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
            'pageTitle' => Translator::translate('admin_pages.review_create_title') . ' - ' . APP_NAME,
            'pageHeading' => Translator::translate('admin_pages.review_create'),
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

        $this->flash('success', Translator::translate('admin_pages.review_added'));
        $this->redirect($productId === null ? '/admin/reviews' : '/admin/reviews?product_id=' . $productId);
    }

    public function edit(string $id): void
    {
        $review = $this->reviewRepository->findById((int) $id);
        if ($review === null) {
            $this->flash('error', Translator::translate('admin_pages.review_missing'));
            $this->redirect('/admin/reviews');
        }

        $this->renderAdmin('admin/reviews/form.php', [
            'pageTitle' => Translator::translate('admin_pages.review_edit_title') . ' - ' . APP_NAME,
            'pageHeading' => Translator::translate('admin_pages.review_edit'),
            'activeMenu' => 'reviews',
            'review' => $review,
            'products' => $this->productRepository->findAll(),
        ]);
    }

    public function update(string $id): void
    {
        $this->verifyCsrf();
        $this->adminReviewService->saveForm($_POST, $_FILES, (int) $id);

        $this->flash('success', Translator::translate('admin_pages.review_updated'));
        $this->redirect('/admin/reviews/edit/' . (int) $id);
    }

    public function delete(string $id): void
    {
        $this->verifyCsrf();
        $this->deleteService->delete('reviews', [$id]);
        $this->flash('success', Translator::translate('admin_pages.review_deleted'));
        $this->redirect('/admin/reviews');
    }
}
