<?php

class AdminProductController extends AdminBaseController
{
    private AdminProductRepositoryInterface $productRepository;
    private CategoryRepositoryInterface $categoryRepository;
    private ImageUploader $uploadService;

    public function __construct(
        AdminProductRepositoryInterface $productRepository,
        CategoryRepositoryInterface $categoryRepository,
        ImageUploader $uploadService
    ) {
        parent::__construct();
        $this->productRepository = $productRepository;
        $this->categoryRepository = $categoryRepository;
        $this->uploadService = $uploadService;
    }

    public function index(): void
    {
        $this->renderAdmin('admin/products/index.php', [
            'pageTitle' => 'Quản lý Sản phẩm - ' . APP_NAME,
            'pageHeading' => 'Quản lý Sản phẩm',
            'activeMenu' => 'products',
            'products' => $this->productRepository->findAll(),
        ]);
    }

    public function create(): void
    {
        $this->renderAdmin('admin/products/form.php', [
            'pageTitle' => 'Thêm Sản phẩm - ' . APP_NAME,
            'pageHeading' => 'Thêm Sản phẩm mới',
            'activeMenu' => 'products',
            'product' => null,
            'categories' => $this->categoryRepository->findAll(),
        ]);
    }

    public function store(): void
    {
        $this->verifyCsrf();
        InputValidator::required($_POST, ['name' => 'Tên sản phẩm']);

        $name = trim((string) ($_POST['name'] ?? ''));
        $slug = trim((string) ($_POST['slug'] ?? '')) ?: $this->slugify($name);
        $image = $this->uploadService->upload($_FILES['image_file'] ?? null) ?: trim((string) ($_POST['image'] ?? ''));
        $gallery = $this->buildGallery($image);

        $categoryId = (int) ($_POST['category_id'] ?? 0);

        $this->productRepository->create([
            'category_id' => $categoryId > 0 ? $categoryId : null,
            'name' => $name,
            'slug' => $slug,
            'description' => trim((string) ($_POST['description'] ?? '')),
            'short_description' => trim((string) ($_POST['short_description'] ?? '')),
            'image' => $image,
            'price' => (float) ($_POST['price'] ?? 0),
            'is_new' => !empty($_POST['is_new']) ? 1 : 0,
            'is_hot' => !empty($_POST['is_hot']) ? 1 : 0,
            'gallery' => json_encode($gallery, JSON_UNESCAPED_UNICODE),
        ]);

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

        $this->renderAdmin('admin/products/form.php', [
            'pageTitle' => 'Sửa Sản phẩm - ' . APP_NAME,
            'pageHeading' => 'Chỉnh sửa Sản phẩm',
            'activeMenu' => 'products',
            'product' => $product,
            'categories' => $this->categoryRepository->findAll(),
        ]);
    }

    public function update(string $id): void
    {
        $this->verifyCsrf();
        InputValidator::required($_POST, ['name' => 'Tên sản phẩm']);
        InputValidator::positiveNumber($_POST, 'price', 'Giá');

        $name = trim((string) ($_POST['name'] ?? ''));
        $slug = trim((string) ($_POST['slug'] ?? '')) ?: $this->slugify($name);
        $uploaded = $this->uploadService->upload($_FILES['image_file'] ?? null);
        $image = $uploaded ?: trim((string) ($_POST['image'] ?? ''));
        $gallery = $this->buildGallery($image);

        $categoryId = (int) ($_POST['category_id'] ?? 0);

        $this->productRepository->update((int) $id, [
            'category_id' => $categoryId > 0 ? $categoryId : null,
            'name' => $name,
            'slug' => $slug,
            'description' => trim((string) ($_POST['description'] ?? '')),
            'short_description' => trim((string) ($_POST['short_description'] ?? '')),
            'image' => $image,
            'price' => (float) ($_POST['price'] ?? 0),
            'is_new' => !empty($_POST['is_new']) ? 1 : 0,
            'is_hot' => !empty($_POST['is_hot']) ? 1 : 0,
            'gallery' => json_encode($gallery, JSON_UNESCAPED_UNICODE),
        ]);

        $this->flash('success', 'Đã cập nhật sản phẩm.');
        $this->redirect('/admin/products');
    }

    public function delete(string $id): void
    {
        $this->verifyCsrf();
        $this->productRepository->delete((int) $id);
        $this->flash('success', 'Đã xóa sản phẩm.');
        $this->redirect('/admin/products');
    }

    /** @return string[] */
    private function buildGallery(string $mainImage): array
    {
        $existingLines = preg_split('/\r\n|\r|\n/', trim((string) ($_POST['gallery_text'] ?? '')));
        $existing = array_values(array_filter(array_map('trim', $existingLines ?: [])));
        $uploaded = $this->uploadService->uploadMultiple($_FILES['gallery_files'] ?? null);

        $gallery = array_values(array_unique(array_merge($existing, $uploaded)));
        if (empty($gallery) && $mainImage !== '') {
            $gallery[] = $mainImage;
        }

        return $gallery;
    }
}
