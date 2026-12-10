<?php

class ProductDetailController extends BaseController
{
    private ProductServiceInterface $productService;
    private NewsServiceInterface $newsService;

    public function __construct(
        LayoutServiceInterface $layoutService,
        SeoMetaServiceInterface $seoMetaService,
        ProductServiceInterface $productService,
        NewsServiceInterface $newsService,
        private ReviewServiceInterface $reviewService,
        private CategoryServiceInterface $categoryService,
        ?SeoSchemaService $seoSchemaService = null
    ) {
        parent::__construct($layoutService, $seoMetaService, $seoSchemaService);
        $this->productService = $productService;
        $this->newsService = $newsService;
    }

    public function index(string $slug): void
    {
        $product = $this->productService->getProductBySlug($slug);
        $product->reviews = $this->reviewService->getProductReviews((int) $product->id);

        $this->render('product_detail.php', [
            'breadcrumbs' => [
                ['name' => 'Trang chủ', 'url' => APP_URL . '/'],
                ['name' => 'Sản phẩm', 'url' => APP_URL . '/san-pham'],
                ...$this->categoryService->getCategoryBreadcrumbs($product->getCategoryId()),
                ['name' => $product->name],
            ],
            'product' => $product,
            'latestNews' => $this->newsService->getLatestNews(4),
            'relatedProducts' => $this->productService->getRelatedProducts($product, 3),
        ], schemaEntity: $product, schemaType: SeoSchemaType::Product);
    }
}
