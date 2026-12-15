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
        private AdminBatchDeleteService $deleteService,
        private ContentTranslations $translations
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
            'pageTitle' => Translator::translate('admin_pages.products') . ' - ' . APP_NAME,
            'pageHeading' => Translator::translate('admin_pages.products'),
            'activeMenu' => 'products',
            'productGroups' => $this->productRepository->searchGroups($search, $categoryIds),
            'searchTerm' => $search,
            'searchLabel' => Translator::translate('admin.product_name'),
            'listFilter' => AdminCategoryList::filter($roots, $rootId),
        ]);
    }

    public function create(): void
    {
        $this->renderAdmin('admin/products/form.php', [
            'pageTitle' => Translator::translate('admin_pages.product_create_title') . ' - ' . APP_NAME,
            'pageHeading' => Translator::translate('admin_pages.product_create'),
            'activeMenu' => 'products',
            'product' => null,
            ...$this->translations->formData(SeoSchemaType::Product, sourceId: $this->queryId('translation_of')),
            'categoryTree' => $this->categoryService->getCategoryTree(),
        ]);
    }

    public function checkSlug(): void
    {
        $this->respondToSlugCheck(
            $this->adminProductService->checkSlug($_GET['name'] ?? '', $_GET['slug'] ?? '', $this->queryId('id'), $this->selectedLanguageCode())
        );
    }

    public function store(): void
    {
        $this->verifyCsrf();
        $this->adminProductService->saveForm($_POST, $_FILES);

        $this->flash('success', Translator::translate('admin_pages.product_added'));
        $this->redirect('/admin/products');
    }

    public function edit(string $id): void
    {
        $product = $this->productRepository->findById((int) $id);
        if ($product === null) {
            $this->flash('error', Translator::translate('admin_pages.product_missing'));
            $this->redirect('/admin/products');
        }

        $this->reviewService->loadProductReviews($product);
        $this->renderAdmin('admin/products/form.php', [
            'pageTitle' => Translator::translate('admin_pages.product_edit_title') . ' - ' . APP_NAME,
            'pageHeading' => Translator::translate('admin_pages.product_edit'),
            'activeMenu' => 'products',
            'product' => $product,
            ...$this->translations->formData(SeoSchemaType::Product, $product),
            'categoryTree' => $this->categoryService->getCategoryTree(),
            ...$this->seoEditor->viewData(SeoSchemaType::Product, (string) $product->id, $product),
        ]);
    }

    public function update(string $id): void
    {
        $this->verifyCsrf();
        $this->adminProductService->saveForm($_POST, $_FILES, (int) $id);

        $this->flash('success', Translator::translate('admin_pages.product_updated'));
        $this->redirect('/admin/products/edit/' . (int) $id);
    }

    public function delete(string $id): void
    {
        $this->verifyCsrf();
        $this->deleteService->delete('products', [$id]);
        $this->flash('success', Translator::translate('admin_pages.product_deleted'));
        $this->redirect('/admin/products');
    }
}
