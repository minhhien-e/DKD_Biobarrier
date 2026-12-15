<?php

class AdminCategoryController extends AdminBaseController
{
    private AdminCategoryRepositoryInterface $categoryRepository;

    public function __construct(
        AdminCategoryRepositoryInterface $categoryRepository,
        private ProductRepositoryInterface $productRepository,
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
            'pageTitle' => Translator::translate('admin_pages.categories') . ' - ' . APP_NAME,
            'pageHeading' => Translator::translate('admin_pages.categories'),
            'activeMenu' => 'categories',
            ...$list,
            'searchTerm' => $search,
            'searchLabel' => Translator::translate('admin.category_name'),
        ]);
    }

    public function create(): void
    {
        $this->renderAdmin('admin/categories/form.php', [
            'pageTitle' => Translator::translate('admin_pages.category_create_title') . ' - ' . APP_NAME,
            'pageHeading' => Translator::translate('admin_pages.category_create'),
            'activeMenu' => 'categories',
            ...$this->adminCategoryService->formData(null, sourceId: $this->queryId('translation_of')),
        ]);
    }

    public function checkSlug(): void
    {
        $this->respondToSlugCheck(
            $this->slugService->checkSlug($_GET['name'] ?? '', $_GET['slug'] ?? '', $this->queryId('id'), language: $this->selectedLanguageCode())
        );
    }

    public function store(): void
    {
        $this->verifyCsrf();
        $this->adminCategoryService->saveForm($_POST, $_FILES);

        $this->flash('success', Translator::translate('admin_pages.category_added'));
        $this->redirect('/admin/categories');
    }

    public function edit(string $id): void
    {
        $category = $this->categoryRepository->findById((int) $id);
        if ($category === null) {
            $this->flash('error', Translator::translate('admin_pages.category_missing'));
            $this->redirect('/admin/categories');
        }

        $category->products = $this->productRepository->findByCategoryId((int) $category->id);
        $this->renderAdmin('admin/categories/form.php', [
            'pageTitle' => Translator::translate('admin_pages.category_edit_title') . ' - ' . APP_NAME,
            'pageHeading' => Translator::translate('admin_pages.category_edit'),
            'activeMenu' => 'categories',
            ...$this->adminCategoryService->formData($category),
        ]);
    }

    public function update(string $id): void
    {
        $this->verifyCsrf();
        $this->adminCategoryService->saveForm($_POST, $_FILES, (int) $id);

        $this->flash('success', Translator::translate('admin_pages.category_updated'));
        $this->redirect('/admin/categories/edit/' . (int) $id);
    }

    public function delete(string $id): void
    {
        $this->verifyCsrf();
        $this->deleteService->delete('categories', [$id]);
        $this->flash('success', Translator::translate('admin_pages.category_deleted'));
        $this->redirect('/admin/categories');
    }
}
