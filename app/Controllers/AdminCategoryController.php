<?php

class AdminCategoryController extends AdminBaseController
{
    private AdminCategoryRepositoryInterface $categoryRepository;
    private ImageUploader $uploadService;

    public function __construct(
        AdminCategoryRepositoryInterface $categoryRepository,
        ImageUploader $uploadService,
        private ProductRepositoryInterface $productRepository,
        private SeoSchemaService $seoSchemaService,
        private SeoMetaServiceInterface $seoMetaService
    ) {
        parent::__construct();
        $this->categoryRepository = $categoryRepository;
        $this->uploadService = $uploadService;
    }

    public function index(): void
    {
        $search = $this->searchTerm();
        $this->renderAdmin('admin/categories/index.php', [
            'pageTitle' => 'Quản lý Danh mục - ' . APP_NAME,
            'pageHeading' => 'Quản lý Danh mục',
            'activeMenu' => 'categories',
            'categories' => $search === '' ? $this->categoryRepository->findAll() : $this->categoryRepository->search($search),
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
        ]);
    }

    public function store(): void
    {
        $this->verifyCsrf();
        InputValidator::required($_POST, ['name' => 'Tên danh mục']);

        $name = trim((string) ($_POST['name'] ?? ''));
        $slug = trim((string) ($_POST['slug'] ?? '')) ?: $this->slugify($name);
        $image = $this->uploadService->upload($_FILES['image_file'] ?? null) ?: trim((string) ($_POST['image'] ?? ''));

        $newId = $this->categoryRepository->create([
            'name' => $name,
            'slug' => $slug,
            'description' => trim((string) ($_POST['description'] ?? '')),
            'image' => $image,
        ]);

        $created = $this->categoryRepository->findById($newId);
        if ($created !== null) {
            $this->seoMetaService->generateDefaultsForEntity(SeoSchemaType::Category, $created);
        }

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
            'schemaEntry' => $this->seoSchemaService->findForTarget(SeoSchemaType::Category, (string) $category->id),
            'metadataEntry' => $this->seoMetaService->findForTarget(SeoSchemaType::Category, (string) $category->id, $category->slug),
            'jsonLdDefaults' => $this->seoSchemaService->build(SeoSchemaType::Category, $category),
        ]);
    }

    public function update(string $id): void
    {
        $this->verifyCsrf();
        InputValidator::required($_POST, ['name' => 'Tên danh mục']);

        $name = trim((string) ($_POST['name'] ?? ''));
        $slug = trim((string) ($_POST['slug'] ?? '')) ?: $this->slugify($name);
        $uploaded = $this->uploadService->upload($_FILES['image_file'] ?? null);
        $image = $uploaded ?: trim((string) ($_POST['image'] ?? ''));

        $this->categoryRepository->update((int) $id, [
            'name' => $name,
            'slug' => $slug,
            'description' => trim((string) ($_POST['description'] ?? '')),
            'image' => $image,
        ]);

        $this->flash('success', 'Đã cập nhật danh mục.');
        $this->redirect('/admin/categories');
    }

    public function delete(string $id): void
    {
        $this->verifyCsrf();
        $categoryId = (int) $id;
        $this->categoryRepository->delete($categoryId);
        $this->flash('success', 'Đã xóa danh mục.');
        $this->redirect('/admin/categories');
    }
}
