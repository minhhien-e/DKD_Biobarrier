<?php

class AdminProductController extends AdminBaseController
{
    private AdminProductRepositoryInterface $productRepository;
    private CategoryRepositoryInterface $categoryRepository;
    private ImageUploader $uploadService;

    public function __construct(
        AdminProductRepositoryInterface $productRepository,
        CategoryRepositoryInterface $categoryRepository,
        ImageUploader $uploadService,
        private SeoSchemaService $seoSchemaService,
        private ReviewServiceInterface $reviewService,
        private AdminProductService $adminProductService,
        private SeoMetaServiceInterface $seoMetaService
    ) {
        parent::__construct();
        $this->productRepository = $productRepository;
        $this->categoryRepository = $categoryRepository;
        $this->uploadService = $uploadService;
    }

    public function index(): void
    {
        $search = $this->searchTerm();
        $this->renderAdmin('admin/products/index.php', [
            'pageTitle' => 'Quản lý Sản phẩm - ' . APP_NAME,
            'pageHeading' => 'Quản lý Sản phẩm',
            'activeMenu' => 'products',
            'products' => $search === '' ? $this->productRepository->findAll() : $this->productRepository->search($search),
            'searchTerm' => $search,
            'searchLabel' => 'Tên sản phẩm',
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

    public function checkSlug(): void
    {
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $result = $this->adminProductService->checkSlug($_GET['name'] ?? '', $_GET['slug'] ?? '', $id === false ? null : $id);

        http_response_code($result['error'] === null ? 200 : 409);
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store');
        echo json_encode($result, JSON_UNESCAPED_UNICODE);
    }

    public function store(): void
    {
        $this->verifyCsrf();
        InputValidator::required($_POST, ['name' => 'Tên sản phẩm']);

        $name = trim((string) ($_POST['name'] ?? ''));
        $slug = $this->adminProductService->validatedSlug($name, $_POST['slug'] ?? '');
        $sku = $this->readSku();
        $image = $this->uploadService->upload($_FILES['image_file'] ?? null) ?: trim((string) ($_POST['image'] ?? ''));
        $gallery = $this->buildGallery($image);

        $categoryId = (int) ($_POST['category_id'] ?? 0);

        $newId = $this->adminProductService->save([
            'category_id' => $categoryId > 0 ? $categoryId : null,
            'name' => $name,
            'slug' => $slug,
            'sku' => $sku,
            'description' => trim((string) ($_POST['description'] ?? '')),
            'short_description' => trim((string) ($_POST['short_description'] ?? '')),
            'image' => $image,
            'price' => (float) ($_POST['price'] ?? 0),
            'is_new' => !empty($_POST['is_new']) ? 1 : 0,
            'is_hot' => !empty($_POST['is_hot']) ? 1 : 0,
            'gallery' => json_encode($gallery, JSON_UNESCAPED_UNICODE),
        ]);

        $created = $this->productRepository->findById($newId);
        if ($created !== null) {
            $this->seoMetaService->generateDefaultsForEntity(SeoSchemaType::Product, $created);
        }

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
            'categories' => $this->categoryRepository->findAll(),
            'schemaEntry' => $this->seoSchemaService->findForTarget(SeoSchemaType::Product, (string) $product->id),
            'metadataEntry' => $this->seoMetaService->findForTarget(SeoSchemaType::Product, (string) $product->id, $product->slug),
            'jsonLdDefaults' => $this->seoSchemaService->build(SeoSchemaType::Product, $product),
        ]);
    }

    public function updateSchema(string $id): void
    {
        $this->verifyCsrf();
        $product = $this->productRepository->findById((int) $id);
        if ($product === null) {
            $this->flash('error', 'Không tìm thấy sản phẩm.');
            $this->redirect('/admin/products');
        }

        $jsonLd = $_POST['json_ld'] ?? '';
        $saved = is_string($jsonLd) && $this->seoSchemaService->saveForTarget(
            SeoSchemaType::Product,
            (string) $product->id,
            trim($jsonLd)
        );
        $this->flash(
            $saved ? 'success' : 'error',
            $saved ? 'Đã lưu JSON-LD của sản phẩm.' : 'Không lưu được. Hãy nhập JSON-LD hợp lệ.'
        );
        $this->redirect('/admin/products/edit/' . $product->id . '#product-json-ld');
    }

    public function update(string $id): void
    {
        $this->verifyCsrf();
        InputValidator::required($_POST, ['name' => 'Tên sản phẩm']);
        InputValidator::positiveNumber($_POST, 'price', 'Giá');

        $name = trim((string) ($_POST['name'] ?? ''));
        $slug = $this->adminProductService->validatedSlug($name, $_POST['slug'] ?? '', (int) $id);
        $sku = array_key_exists('sku', $_POST) ? ['sku' => $this->readSku()] : [];
        $uploaded = $this->uploadService->upload($_FILES['image_file'] ?? null);
        $image = $uploaded ?: trim((string) ($_POST['image'] ?? ''));
        $gallery = $this->buildGallery($image);

        $categoryId = (int) ($_POST['category_id'] ?? 0);

        $this->adminProductService->save($sku + [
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
        ], (int) $id);

        $this->flash('success', 'Đã cập nhật sản phẩm.');
        $this->redirect('/admin/products');
    }

    public function delete(string $id): void
    {
        $this->verifyCsrf();
        $productId = (int) $id;
        $this->productRepository->delete($productId);
        $this->flash('success', 'Đã xóa sản phẩm.');
        $this->redirect('/admin/products');
    }

    private function readSku(): string
    {
        $value = $_POST['sku'] ?? '';
        if (!is_string($value) || mb_strlen(trim($value), 'UTF-8') > 100) {
            throw new ValidationException('SKU không hợp lệ.', ['sku' => 'SKU phải là văn bản tối đa 100 ký tự.']);
        }

        return trim($value);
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
