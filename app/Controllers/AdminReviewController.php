<?php

class AdminReviewController extends AdminBaseController
{
    private AdminReviewRepositoryInterface $reviewRepository;
    private ImageUploader $uploadService;

    public function __construct(
        AdminReviewRepositoryInterface $reviewRepository,
        ImageUploader $uploadService,
        private ProductRepositoryInterface $productRepository
    ) {
        parent::__construct();
        $this->reviewRepository = $reviewRepository;
        $this->uploadService = $uploadService;
    }

    public function index(): void
    {
        $search = $this->searchTerm();
        $this->renderAdmin('admin/reviews/index.php', [
            'pageTitle' => 'Quản lý Đánh giá - ' . APP_NAME,
            'pageHeading' => 'Quản lý Đánh giá khách hàng',
            'activeMenu' => 'reviews',
            'reviews' => $search === '' ? $this->reviewRepository->findAll() : $this->reviewRepository->search($search),
            'searchTerm' => $search,
            'searchLabel' => 'Tên người đánh giá',
        ]);
    }

    public function create(): void
    {
        $this->renderAdmin('admin/reviews/form.php', [
            'pageTitle' => 'Thêm Đánh giá - ' . APP_NAME,
            'pageHeading' => 'Thêm Đánh giá mới',
            'activeMenu' => 'reviews',
            'review' => null,
            'products' => $this->productRepository->findAll(),
        ]);
    }

    public function store(): void
    {
        $this->verifyCsrf();
        InputValidator::required($_POST, ['author' => 'Tên khách hàng', 'content' => 'Nội dung']);

        $productId = $this->readProductId();
        $avatar = $this->uploadService->upload($_FILES['avatar_file'] ?? null) ?: trim((string) ($_POST['avatar'] ?? ''));

        $this->reviewRepository->create([
            'product_id' => $productId,
            'author' => trim((string) ($_POST['author'] ?? '')),
            'customer_type' => trim((string) ($_POST['customer_type'] ?? '')),
            'avatar' => $avatar,
            'image' => '',
            'content' => trim((string) ($_POST['content'] ?? '')),
            'rating' => max(1, min(5, (int) ($_POST['rating'] ?? 5))),
        ]);

        $this->flash('success', 'Đã thêm đánh giá mới.');
        $this->redirect('/admin/reviews');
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
        InputValidator::required($_POST, ['author' => 'Tên khách hàng', 'content' => 'Nội dung']);

        $product = array_key_exists('product_id', $_POST) ? ['product_id' => $this->readProductId()] : [];
        $uploaded = $this->uploadService->upload($_FILES['avatar_file'] ?? null);
        $avatar = $uploaded ?: trim((string) ($_POST['avatar'] ?? ''));

        $this->reviewRepository->update((int) $id, $product + [
            'author' => trim((string) ($_POST['author'] ?? '')),
            'customer_type' => trim((string) ($_POST['customer_type'] ?? '')),
            'avatar' => $avatar,
            'content' => trim((string) ($_POST['content'] ?? '')),
            'rating' => max(1, min(5, (int) ($_POST['rating'] ?? 5))),
        ]);

        $this->flash('success', 'Đã cập nhật đánh giá.');
        $this->redirect('/admin/reviews');
    }

    public function delete(string $id): void
    {
        $this->verifyCsrf();
        $this->reviewRepository->delete((int) $id);
        $this->flash('success', 'Đã xóa đánh giá.');
        $this->redirect('/admin/reviews');
    }

    private function readProductId(): ?int
    {
        $value = $_POST['product_id'] ?? '';
        if ($value === '') {
            return null;
        }

        $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false || $this->productRepository->findById($id) === null) {
            throw new ValidationException('Sản phẩm không hợp lệ.', ['product_id' => 'Hãy chọn một sản phẩm hiện có.']);
        }

        return $id;
    }
}
