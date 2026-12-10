<?php

class AdminReviewController extends AdminBaseController
{
    private AdminReviewRepositoryInterface $reviewRepository;
    private ImageUploader $uploadService;

    public function __construct(
        AdminReviewRepositoryInterface $reviewRepository,
        ImageUploader $uploadService
    ) {
        parent::__construct();
        $this->reviewRepository = $reviewRepository;
        $this->uploadService = $uploadService;
    }

    public function index(): void
    {
        $this->renderAdmin('admin/reviews/index.php', [
            'pageTitle' => 'Quản lý Đánh giá - ' . APP_NAME,
            'pageHeading' => 'Quản lý Đánh giá khách hàng',
            'activeMenu' => 'reviews',
            'reviews' => $this->reviewRepository->findAll(),
        ]);
    }

    public function create(): void
    {
        $this->renderAdmin('admin/reviews/form.php', [
            'pageTitle' => 'Thêm Đánh giá - ' . APP_NAME,
            'pageHeading' => 'Thêm Đánh giá mới',
            'activeMenu' => 'reviews',
            'review' => null,
        ]);
    }

    public function store(): void
    {
        $this->verifyCsrf();
        InputValidator::required($_POST, ['author' => 'Tên khách hàng', 'content' => 'Nội dung']);

        $avatar = $this->uploadService->upload($_FILES['avatar_file'] ?? null) ?: trim((string) ($_POST['avatar'] ?? ''));

        $this->reviewRepository->create([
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
        ]);
    }

    public function update(string $id): void
    {
        $this->verifyCsrf();
        InputValidator::required($_POST, ['author' => 'Tên khách hàng', 'content' => 'Nội dung']);

        $uploaded = $this->uploadService->upload($_FILES['avatar_file'] ?? null);
        $avatar = $uploaded ?: trim((string) ($_POST['avatar'] ?? ''));

        $this->reviewRepository->update((int) $id, [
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
}
