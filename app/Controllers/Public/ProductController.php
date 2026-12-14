<?php

class ProductController extends BaseController
{
    private ProductServiceInterface $productService;
    private CategoryServiceInterface $categoryService;
    private ReviewServiceInterface $reviewService;

    public function __construct(
        LayoutServiceInterface $layoutService,
        SeoMetaServiceInterface $seoMetaService,
        ProductServiceInterface $productService,
        CategoryServiceInterface $categoryService,
        ReviewServiceInterface $reviewService,
        ?SeoSchemaService $seoSchemaService = null,
        ?BreadcrumbService $breadcrumbService = null
    ) {
        parent::__construct($layoutService, $seoMetaService, $seoSchemaService, $breadcrumbService);
        $this->productService = $productService;
        $this->categoryService = $categoryService;
        $this->reviewService = $reviewService;
    }

    public function index(): void
    {
        $query = $_GET['search'] ?? '';
        $products = $this->productService->searchCatalog(is_string($query) ? trim($query) : '', RequestLanguage::current());

        $this->render('products.php', [
            'heading' => Translator::translate('product.catalog.title'),
            'products' => $products,
            'reviews' => $this->reviewService->getReviews(4),
        ], pageKey: 'san-pham');
    }

    public function byCategory(Category $category): void
    {
        $this->categoryService->loadCategoryContents($category);

        $this->render('products.php', [
            'heading' => $category->name,
            'subcategories' => $category->children,
            'products' => $category->products,
            'reviews' => $this->reviewService->getReviews(4),
        ], schemaEntity: $category, schemaType: SeoSchemaType::Category);
    }
}
