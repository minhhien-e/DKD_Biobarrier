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
            'pageTitle' => $product->name . ' - ' . APP_NAME,
            'metaDescription' => $product->shortDescription !== ''
                ? $product->shortDescription
                : 'Thông tin chi tiết sản phẩm ' . $product->name . ' của ' . APP_NAME . '.',
            'ogImage' => $product->image,
            'breadcrumbs' => [
                ['name' => 'Trang chủ', 'url' => APP_URL . '/'],
                ['name' => 'Sản phẩm', 'url' => APP_URL . '/san-pham'],
                ['name' => $product->name],
            ],
            'product' => $product,
            'latestNews' => $this->newsService->getLatestNews(4),
            'relatedProducts' => $this->productService->getRelatedProducts($product, 3),
        ], schemaEntity: $product, schemaType: SeoSchemaType::Product);
    }
}
