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
        ?SeoSchemaService $seoSchemaService = null
    ) {
        parent::__construct($layoutService, $seoMetaService, $seoSchemaService);
        $this->productService = $productService;
        $this->categoryService = $categoryService;
        $this->reviewService = $reviewService;
    }

    public function index(): void
    {
        $query = $_GET['search'] ?? '';
        $products = $this->productService->searchCatalog(is_string($query) ? trim($query) : '');

        $this->render('products.php', [
            'heading' => 'Tất cả sản phẩm',
            'breadcrumbs' => [
                ['name' => 'Trang chủ', 'url' => APP_URL . '/'],
                ['name' => 'Sản phẩm'],
            ],
            'products' => $products,
            'reviews' => $this->reviewService->getReviews(4),
        ]);
    }

    public function byCategory(string $slug): void
    {
        $category = $this->categoryService->getCategoryBySlug($slug);
        $ancestors = $this->categoryService->getCategoryBreadcrumbs($category->id);
        array_pop($ancestors);

        $this->render('products.php', [
            'heading' => $category->name,
            'breadcrumbs' => [
                ['name' => 'Trang chủ', 'url' => APP_URL . '/'],
                ['name' => 'Sản phẩm', 'url' => APP_URL . '/san-pham'],
                ...$ancestors,
                ['name' => $category->name],
            ],
            'subcategories' => $category->children,
            'products' => $category->products,
            'reviews' => $this->reviewService->getReviews(4),
        ], schemaEntity: $category, schemaType: SeoSchemaType::Category);
    }
}
